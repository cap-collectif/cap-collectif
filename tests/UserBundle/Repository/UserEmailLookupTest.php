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
        $configuration = Setup::createXMLMetadataConfiguration([__DIR__ . '/fixtures'], true);
        $this->em = EntityManager::create(['driver' => 'pdo_sqlite', 'memory' => true], $configuration);
        (new SchemaTool($this->em))->createSchema([$this->em->getClassMetadata(User::class)]);
        $repository = $this->em->getRepository(User::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        $this->repository = $repository;
        $user = (new User())->setId('mixed-case-account')->setEmail('MiXeD@example.com');
        $user->setEmailCanonical('mixed@example.com');
        $this->em->persist($user);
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
        $user = $this->repository->findOneByEmail('MiXeD@example.com');
        self::assertInstanceOf(User::class, $user);
        self::assertSame('mixed-case-account', $user->getId());
        self::assertNull($this->repository->findOneByEmail('mixed@example.com'));
        self::assertNull($this->repository->findOneByEmail('MIXED@EXAMPLE.COM'));
    }

    /** @dataProvider canonicalLookups */
    public function testCanonicalLookupNormalizesInputAndSearchesTheCanonicalColumn(string $email): void
    {
        $user = $this->repository->findOneByCanonicalEmail($email);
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
        self::assertNull($this->repository->findOneByCanonicalEmail(' mixed@example.com '));
        self::assertNull($this->repository->findOneByCanonicalEmail('unknown@example.com'));
    }
}
