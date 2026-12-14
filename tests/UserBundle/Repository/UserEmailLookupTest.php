<?php

namespace Capco\Tests\UserBundle\Repository;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\ORM\Tools\Setup;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the production repository on an isolated, case-sensitive SQL database, independently of MySQL collation.
 */
final class UserEmailLookupTest extends TestCase
{
    private EntityManager $em;
    private UserRepository $repository;

    protected function setUp(): void
    {
        // SQLite's default BINARY collation exposes missing input canonicalization.
        $configuration = Setup::createXMLMetadataConfiguration(paths: [__DIR__ . '/fixtures'], isDevMode: true);
        $this->em = EntityManager::create(connection: ['driver' => 'pdo_sqlite', 'memory' => true], config: $configuration);
        (new SchemaTool(em: $this->em))->createSchema(classes: [$this->em->getClassMetadata(className: User::class)]);
        $repository = $this->em->getRepository(entityName: User::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        $this->repository = $repository;
        $user = (new User())->setId(id: 'mixed-case-account')->setEmail(email: 'MiXeD@example.com');
        $user->setEmailCanonical(emailCanonical: 'mixed@example.com');
        $this->em->persist(entity: $user);
        $this->em->flush();
        $this->em->clear();
    }

    protected function tearDown(): void
    {
        $this->em->close();
        $this->em->getConnection()->close();
        parent::tearDown();
    }

    public function testRawEmailLookupPreservesItsExistingSemantics(): void
    {
        $user = $this->repository->findOneByEmail(email: 'MiXeD@example.com');
        self::assertInstanceOf(User::class, $user);
        self::assertSame('mixed-case-account', $user->getId());
        self::assertNull($this->repository->findOneByEmail(email: 'mixed@example.com'));
        self::assertNull($this->repository->findOneByEmail(email: 'MIXED@EXAMPLE.COM'));
    }

    /** @dataProvider canonicalLookups */
    public function testCanonicalLookupNormalizesInputAndSearchesTheCanonicalColumn(string $email): void
    {
        $user = $this->repository->findOneByCanonicalEmail(email: $email);
        self::assertInstanceOf(User::class, $user);
        self::assertSame('mixed-case-account', $user->getId());
        self::assertSame('MiXeD@example.com', $user->getEmail());
    }

    /** @return iterable<string, array{string}> */
    public static function canonicalLookups(): iterable
    {
        yield 'lowercase input' => ['mixed@example.com'];

        yield 'uppercase input' => ['MIXED@EXAMPLE.COM'];

        yield 'mixed-case input' => ['MiXeD@example.com'];
    }

    public function testCanonicalLookupDoesNotTrimOrMatchAnUnknownEmail(): void
    {
        self::assertNull($this->repository->findOneByCanonicalEmail(email: ' mixed@example.com '));
        self::assertNull($this->repository->findOneByCanonicalEmail(email: 'unknown@example.com'));
    }
}
