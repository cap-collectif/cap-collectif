<?php

namespace Capco\Tests\Service;

use Capco\AppBundle\Entity\CustomCodeVersion;
use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\GraphQL\Mutation\UpdateSiteParameterMutation;
use Capco\AppBundle\Repository\CustomCodeVersionRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\Service\CustomCodeVersioningService;
use Doctrine\DBAL\Logging\SQLLogger;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validation;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason The shared service factory asserts Doctrine transaction depth and cache-invalidation call
 * counts instead of only versioning results.
 */
class CustomCodeVersioningServiceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private string $databaseName;
    private string $versionId;

    protected function setUp(): void
    {
        self::bootKernel();
        $original = self::getContainer()->get(id: 'doctrine')->getManager();
        $this->databaseName = 'custom_code_test_' . bin2hex(string: random_bytes(length: 6));
        $original->getConnection()->getSchemaManager()->createDatabase($this->databaseName);
        $params = $original->getConnection()->getParams();
        unset($params['url']);
        $params['dbname'] = $this->databaseName;
        $this->entityManager = EntityManager::create(connection: $params, config: $original->getConfiguration(), eventManager: $original->getEventManager());

        // Use an isolated MySQL schema so concurrent commits cannot touch application data.
        $transform = fn (string $class) => $this->entityManager->getClassMetadata(className: $class);

        $mappedValues = [];

        foreach ([SiteParameter::class, SiteParameterTranslation::class, CustomCodeVersion::class] as $key => $class) {
            $mappedValues[$key] = $transform(class: $class);
        }

        (new SchemaTool(em: $this->entityManager))->createSchema(classes: $mappedValues);
        $parameter = (new SiteParameter())->setKeyname(keyname: 'contact.customcode')->setValue(value: null);
        $version = (new CustomCodeVersion())
            ->setKeyname(keyname: 'contact.customcode')
            ->setTitle(title: 'Initial version')
            ->setAuthorName(authorName: 'Test')
            ->setContent(content: '<script>initial</script>')
            ->setContentHash(contentHash: CustomCodeVersioningService::hashContent(content: '<script>initial</script>'))
            ->setType(type: CustomCodeVersion::TYPE_INITIAL)
        ;
        $this->entityManager->persist(entity: $parameter);
        $this->entityManager->persist(entity: $version);
        $this->entityManager->flush();
        $this->versionId = $version->getId();
        $this->entityManager->clear();
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager)) {
            $this->entityManager->getConnection()->close();
        }
        if (isset($this->databaseName)) {
            self::getContainer()->get(id: 'doctrine')->getConnection()->getSchemaManager()->dropDatabase($this->databaseName);
        }

        parent::tearDown();
    }

    /**
     * @dataProvider operations
     *
     * @requires extension pcntl
     * @requires extension posix
     */
    public function testConcurrentWritesRejectAStalePreloadedParameter(string $operation): void
    {
        $sockets = stream_socket_pair(domain: \STREAM_PF_UNIX, type: \STREAM_SOCK_STREAM, protocol: \STREAM_IPPROTO_IP);
        self::assertNotFalse($sockets);
        foreach ($sockets as $socket) {
            stream_set_timeout(stream: $socket, seconds: 15);
        }

        // No PDO socket may be shared across fork: each process reconnects independently.
        $this->entityManager->getConnection()->close();
        self::getContainer()->get(id: 'doctrine')->getConnection()->close();
        $pid = pcntl_fork();
        self::assertNotSame(-1, $pid);
        if (0 === $pid) {
            fclose(stream: $sockets[0]);
            $socket = $sockets[1];

            try {
                $this->entityManager->getRepository(SiteParameter::class)->findOneBy(criteria: ['keyname' => 'contact.customcode']);
                fwrite(stream: $socket, data: "preloaded\n");
                if ("write\n" !== fgets(stream: $socket)) {
                    throw new \RuntimeException(message: 'Timed out waiting for the first writer.');
                }

                $this->entityManager->getConnection()->getConfiguration()->setSQLLogger(logger: new class(socket: $socket) implements SQLLogger {
                    private bool $signaled = false;

                    /** @param resource $socket */
                    public function __construct(private $socket) {}

                    public function startQuery($sql, ?array $params = null, ?array $types = null): void
                    {
                        // The INSERT branch also makes the test reproduce the original unlocked implementation.
                        if (!$this->signaled && (str_contains(haystack: $sql, needle: 'FOR UPDATE') || str_starts_with(haystack: $sql, needle: 'INSERT INTO custom_code_version'))) {
                            fwrite(stream: $this->socket, data: "writing\n");
                            $this->signaled = true;
                        }
                    }

                    public function stopQuery(): void {}
                });
                $this->writeVersion(service: $this->service(writes: false), operation: $operation, url: null, content: '<script>concurrent</script>');
                fwrite(stream: $socket, data: "SUCCESS\n");
            } catch (UserError $error) {
                fwrite(stream: $socket, data: $error->getMessage() . "\n");
            } catch (\Throwable $error) {
                fwrite(stream: $socket, data: $error::class . ': ' . $error->getMessage() . "\n");
            }
            fclose(stream: $socket);
            $this->entityManager->getConnection()->close();

            exit(0);
        }

        fclose(stream: $sockets[1]);
        $connection = $this->entityManager->getConnection();

        try {
            self::assertSame("preloaded\n", fgets(stream: $sockets[0]));
            // Hold the first service call's transaction open until the second writer reaches SQL.
            $connection->beginTransaction();
            $first = $this->writeVersion(service: $this->service(writes: true), operation: 'commit');
            fwrite(stream: $sockets[0], data: "write\n");
            self::assertSame("writing\n", fgets(stream: $sockets[0]));
            $connection->commit();
            self::assertSame("CONFLICT\n", fgets(stream: $sockets[0]));
            pcntl_waitpid(process_id: $pid, status: $status);
            self::assertSame(0, pcntl_wexitstatus(status: $status));
            $pid = 0;

            self::assertSame(2, (int) $connection->fetchOne(query: 'SELECT COUNT(*) FROM custom_code_version'));
            self::assertSame('<script>committed</script>', $connection->fetchOne(query: 'SELECT value FROM site_parameter'));
            self::assertSame(CustomCodeVersioningService::hashContent(content: null), $first->getPreviousContentHash());
        } finally {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            if ($pid > 0) {
                posix_kill(process_id: $pid, signal: \SIGKILL);
                pcntl_waitpid(process_id: $pid, status: $status);
            }
            fclose(stream: $sockets[0]);
        }
    }

    /**
     * @dataProvider operations
     */
    public function testReferenceUrlLengthIsCheckedBeforeWriting(string $operation): void
    {
        $url = str_pad(string: 'https://example.com/', length: 2048, pad_string: 'a');

        try {
            $this->writeVersion(service: $this->service(writes: false), operation: $operation, url: $url . 'a');
            self::fail('An oversized URL must be rejected.');
        } catch (UserError $error) {
            self::assertSame(CustomCodeVersioningService::INVALID_REFERENCE_URL, $error->getMessage());
        }

        self::assertSame(1, $this->entityManager->getRepository(CustomCodeVersion::class)->count(criteria: []));
        $version = $this->writeVersion(service: $this->service(writes: true), operation: $operation, url: '  ' . $url . '  ');
        self::assertSame($url, $version->getReferenceUrl());
    }

    public static function operations(): \Generator
    {
        yield 'commit' => ['commit'];

        yield 'restore' => ['restore'];
    }

    public function testAConflictLeavesTheEntityManagerUsable(): void
    {
        $first = $this->writeVersion(service: $this->service(writes: true), operation: 'commit');

        try {
            $this->writeVersion(service: $this->service(writes: false), operation: 'commit', url: null, content: '<script>concurrent</script>');
            self::fail('A stale hash must be rejected.');
        } catch (UserError $error) {
            self::assertSame(CustomCodeVersioningService::CONFLICT, $error->getMessage());
        }

        self::assertTrue($this->entityManager->isOpen());
        self::assertFalse($this->entityManager->getConnection()->isTransactionActive());
        $next = $this->service(writes: true)->commit(keyname: 'contact.customcode', content: '<script>next</script>', title: 'Next', authorName: 'Test', description: null, referenceUrl: null, baseContentHash: $first->getContentHash());
        self::assertSame($first->getContentHash(), $next->getPreviousContentHash());
    }

    private function service(bool $writes): CustomCodeVersioningService
    {
        $cache = $this->createMock(UpdateSiteParameterMutation::class);
        $transactionDepth = $this->entityManager->getConnection()->getTransactionNestingLevel();
        $cache->expects($writes ? $this->once() : $this->never())->method('invalidateCache')
            ->willReturnCallback(function () use ($transactionDepth): void {
                self::assertSame($transactionDepth, $this->entityManager->getConnection()->getTransactionNestingLevel());
            })
        ;

        return new CustomCodeVersioningService(
            entityManager: $this->entityManager,
            customCodeVersionRepository: new CustomCodeVersionRepository(em: $this->entityManager, class: $this->entityManager->getClassMetadata(className: CustomCodeVersion::class)),
            siteParameterRepository: new SiteParameterRepository(em: $this->entityManager, class: $this->entityManager->getClassMetadata(className: SiteParameter::class)),
            updateSiteParameterMutation: $cache,
            validator: Validation::createValidator()
        );
    }

    private function writeVersion(
        CustomCodeVersioningService $service,
        string $operation,
        ?string $url = null,
        string $content = '<script>committed</script>'
    ): CustomCodeVersion {
        if ('restore' === $operation) {
            return $service->restore(versionId: $this->versionId, title: 'Restore', authorName: 'Test', description: null, referenceUrl: $url, baseContentHash: CustomCodeVersioningService::hashContent(content: null));
        }

        return $service->commit(keyname: 'contact.customcode', content: $content, title: 'Commit', authorName: 'Test', description: null, referenceUrl: $url, baseContentHash: CustomCodeVersioningService::hashContent(content: null));
    }
}
