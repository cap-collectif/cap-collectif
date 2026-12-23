<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\DataFixtures\ORM\BenchmarkFixtures;
use Capco\AppBundle\DataFixtures\ORM\DevFixtures;
use Capco\AppBundle\DataFixtures\ORM\FixtureGroupSelection;
use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\DataFixtures\ORM\QaFixtures;
use Capco\AppBundle\DataFixtures\Processor\MediaProcessor;
use Capco\AppBundle\DataFixtures\Processor\ProgressBarProcessor;
use Capco\AppBundle\Faker\AddressProvider;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\DataFixtures\ReferenceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\UnitOfWork;
use Faker\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the real fixture definitions without writing to shared services.
 */
final class PlatformFixturesTest extends TestCase
{
    public function testTestEnvironmentUsesDevelopmentFixturesWithExplicitVoteIds(): void
    {
        $group = FixtureGroupSelection::forEnvironment(environment: 'test');
        self::assertSame('dev', $group);
        $objects = $this->fixtures(class: DevFixtures::class)->build();
        $response = $objects['officialResponse22'];
        self::assertSame($response, $objects['officialResponseAuthor7']->getOfficialResponse());
        self::assertSame(
            [$objects['officialResponseAuthor8'], $objects['officialResponseAuthor7']],
            $response->getAuthors()->toArray(),
        );
        self::assertSame(12801, $objects['debateAnonymousArgumentVote1']->getId());
        self::assertSame(12802, $objects['daavEmailingAgainst']->getId());
    }

    public function testQaProposalBelongsToTheQaAuthorAndForm(): void
    {
        $objects = $this->fixtures(class: QaFixtures::class)->build();
        $proposal = $objects['proposalBP1'];

        self::assertSame($objects['userOrgaMax'], $proposal->getAuthor());
        self::assertSame($objects['proposalformBP'], $proposal->getProposalForm());
    }

    public function testBenchmarkProjectsAndPostsHaveTheirExpectedCreators(): void
    {
        $objects = $this->fixtures(class: BenchmarkFixtures::class)->build();

        self::assertSame($objects['admin'], $objects['project1']->getCreator());
        self::assertSame($objects['postannexe1'], $objects['postAuthor1']->getPost());
        self::assertSame($objects['voter2'], $objects['postAuthor1']->getAuthor());
    }

    public function testCircularReferencesReuseTheSameProjectAndAuthor(): void
    {
        $objects = $this->fixtures(class: DevFixtures::class, root: __DIR__)->build();

        self::assertSame($objects['project'], $objects['author']->getProject());
        self::assertSame([$objects['author']], $objects['project']->getAuthors()->toArray());
    }

    public function testDuplicateNameCannotReplaceAnExistingReference(): void
    {
        $fixtures = $this->fixtures(class: DevFixtures::class, root: __DIR__);
        $fixtures->addReference(name: 'project', object: new \stdClass());

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Duplicate fixture project.');
        $fixtures->build();
    }

    public function testMissingReferenceReportsItsName(): void
    {
        $fixtures = $this->fixtures(class: DevFixtures::class, root: __DIR__);

        $this->expectException(\OutOfBoundsException::class);
        $this->expectExceptionMessage('missingProject');
        $fixtures->getReference(name: 'missingProject');
    }

    public function testWrongReferenceTypeReportsTheExpectedClass(): void
    {
        $fixtures = $this->fixtures(class: DevFixtures::class, root: __DIR__);
        $fixtures->build();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Fixture project must be an instance of ' . User::class);
        $fixtures->getReference(name: 'project', class: User::class);
    }

    /** @param class-string<PlatformFixtures> $class */
    private function fixtures(string $class, ?string $root = null): PlatformFixtures
    {
        $faker = Factory::create();
        $parameters = $this->createStub(ParameterBagInterface::class);
        $parameters->method('get')->willReturnCallback(static fn (string $name): string => match ($name) {
            'kernel.project_dir' => $root ?? \dirname(path: __DIR__, levels: 2),
            default => 'test',
        });
        $fixtures = new $class(
            parameters: $parameters,
            faker: $faker,
            addressProvider: new AddressProvider(generator: $faker, faker: $faker),
            media: $this->createStub(MediaProcessor::class),
            progress: new ProgressBarProcessor(),
        );
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('getUnitOfWork')->willReturn($this->createStub(UnitOfWork::class));
        $fixtures->setReferenceRepository(referenceRepository: new ReferenceRepository(manager: $manager));

        return $fixtures;
    }
}
