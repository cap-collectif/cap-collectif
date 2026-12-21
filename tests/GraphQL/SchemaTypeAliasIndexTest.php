<?php

namespace Capco\Tests\GraphQL;

use Capco\AppBundle\GraphQL\__generated__\InternalProjectType;
use Capco\AppBundle\GraphQL\__generated__\PreviewProjectType;
use Capco\AppBundle\GraphQL\__generated__\PublicProjectType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies schema isolation and lazy alias resolution through the configured executor.
 */
final class SchemaTypeAliasIndexTest extends KernelTestCase
{
    public function testSameNameResolvesToTheReachableTypeWithoutScanningTheSchema(): void
    {
        $executor = self::getContainer()->get(id: 'overblog_graphql.request_executor');
        foreach ([
            'public' => PublicProjectType::class,
            'preview' => PreviewProjectType::class,
            'internal' => InternalProjectType::class,
            'dev' => InternalProjectType::class,
        ] as $name => $expectedClass) {
            $schema = $executor->getSchema($name);
            $config = $schema->getConfig();
            $loadAll = $config->types;
            $config->types = static function () use ($name) {
                self::fail("Looking up Project loaded every type in the {$name} schema.");
            };

            try {
                self::assertInstanceOf($expectedClass, $schema->getType('Project'));
            } finally {
                $config->types = $loadAll;
            }
        }

        $loadPublicType = $executor->getSchema('public')->getConfig()->typeLoader;
        $loadInternalType = $executor->getSchema('internal')->getConfig()->typeLoader;
        self::assertNull($loadPublicType('ProposalOrder'));
        self::assertNull($loadInternalType('UnknownAliasForRegressionTest'));
    }
}
