<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\DataFixtures\ORM\FixtureIdGenerator;
use Capco\AppBundle\Entity\Locale;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Id\AbstractIdGenerator;
use Doctrine\ORM\Id\IdentityGenerator;
use Doctrine\ORM\Mapping\ClassMetadata;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the two ID policies for the same entity class.
 */
final class FixtureIdGeneratorTest extends TestCase
{
    public function testExplicitAndGeneratedIdsCanCoexistForOneClass(): void
    {
        $english = new Locale(code: 'en-GB', traductionKey: 'english');
        $english->setId(id: 'locale-en-GB');
        $spanish = new Locale(code: 'es-ES', traductionKey: 'spanish');
        $metadata = $this->createStub(ClassMetadata::class);
        $metadata->method('getIdentifierValues')->willReturnMap([
            [$english, ['id' => 'locale-en-GB']],
            [$spanish, []],
        ]);
        $manager = $this->createStub(EntityManager::class);
        $manager->method('getClassMetadata')->willReturn($metadata);
        $original = $this->createStub(AbstractIdGenerator::class);
        $original->method('generate')->willReturn('generated-id');
        $generator = new FixtureIdGenerator(generator: $original);

        self::assertSame('locale-en-GB', $generator->generate(em: $manager, entity: $english));
        self::assertSame('generated-id', $generator->generate(em: $manager, entity: $spanish));
    }

    public function testDatabaseGeneratedIdsAreStillReadAfterInsertion(): void
    {
        $generator = new FixtureIdGenerator(generator: new IdentityGenerator());

        self::assertTrue($generator->isPostInsertGenerator());
    }
}
