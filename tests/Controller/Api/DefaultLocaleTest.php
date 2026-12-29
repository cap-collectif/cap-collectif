<?php

declare(strict_types=1);

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\DataFixtures\ORM\ProdFixtures;
use Capco\AppBundle\Entity\Locale;
use Capco\Tests\IdentityWebTestCase;
use Doctrine\Common\DataFixtures\ReferenceRepository;

/**
 * @internal
 *
 * @phpunit-status compliant
 */
final class DefaultLocaleTest extends IdentityWebTestCase
{
    public static function featureFlagOverrides(): array
    {
        return [...parent::featureFlagOverrides(), 'multilangue' => false];
    }

    public function testFirstGraphqlRequestsUseTheProductionDefaultLocale(): void
    {
        // Shadow the development locales only on this connection, without purging other fixtures.
        $connection = $this->em->getConnection();
        $connection->executeStatement(sql: 'CREATE TEMPORARY TABLE locale (UNIQUE (code)) AS SELECT * FROM locale AS original WHERE 1 = 0');

        try {
            $fixtures = self::getContainer()->get(id: ProdFixtures::class);
            $fixtures->setReferenceRepository(referenceRepository: new ReferenceRepository(manager: $this->em));
            foreach ($fixtures->build() as $object) {
                if ($object instanceof Locale) {
                    $this->em->persist($object);
                }
            }
            $this->em->flush();

            $this->assertGraphqlPreservesLocales(defaultCode: 'fr-FR');
        } finally {
            $connection->executeStatement(sql: 'DROP TEMPORARY TABLE locale');
        }
    }

    public function testGraphqlPreservesAnExistingEnglishDefault(): void
    {
        $this->em->getConnection()->executeStatement(sql: "UPDATE locale SET is_default = (code = 'en-GB')");

        $this->assertGraphqlPreservesLocales(defaultCode: 'en-GB');
    }

    private function assertGraphqlPreservesLocales(string $defaultCode): void
    {
        $connection = $this->em->getConnection();
        $query = 'SELECT code, id, is_enabled, is_published, is_default FROM locale ORDER BY code';
        $before = $connection->fetchAllAssociativeIndexed(query: $query);
        $defaults = array_filter(array: $before, callback: static fn (array $row): bool => (bool) $row['is_default']);
        self::assertSame([$defaultCode], array_keys(array: $defaults));
        self::assertTrue((bool) $before[$defaultCode]['is_enabled']);
        self::assertTrue((bool) $before[$defaultCode]['is_published']);

        for ($request = 1; $request <= 2; ++$request) {
            self::assertSame(['__typename' => 'Query'], $this->graphql(query: '{ __typename }'));
            self::assertSame($before, $connection->fetchAllAssociativeIndexed(query: $query));
        }
    }
}
