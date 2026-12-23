<?php

namespace Capco\Tests\GraphQL;

use Capco\AppBundle\GraphQL\__generated__\AddCommentInputType;
use Capco\AppBundle\GraphQL\__generated__\InternalProjectType;
use Capco\AppBundle\GraphQL\__generated__\PreviewProjectType;
use Capco\AppBundle\GraphQL\__generated__\PublicProjectType;
use Capco\AppBundle\GraphQL\IndexedSchemaBuilder;
use Overblog\GraphQLBundle\Definition\Builder\SchemaBuilder;
use Overblog\GraphQLBundle\Request\Executor;
use Overblog\GraphQLBundle\Resolver\TypeResolver;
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
    public function testIndexedTypeMatchesTheResolverAliasAfterKernelReset(): void
    {
        self::bootKernel(options: ['debug' => false]);
        $executor = self::getContainer()->get(id: Executor::class);
        \assert(assertion: $executor instanceof Executor);
        $schema = $executor->getSchema(name: 'internal');
        $type = $schema->getType(name: 'ValueResponse');
        self::assertNotNull($type);

        self::getContainer()->get(id: 'services_resetter')->reset();

        $resolver = self::getContainer()->get(id: TypeResolver::class);
        \assert(assertion: $resolver instanceof TypeResolver);
        self::assertSame($type, $resolver->resolve(alias: 'InternalValueResponse'));
    }

    public function testResettableSchemaKeepsIndexedLookupsAfterRebuilding(): void
    {
        self::bootKernel(options: ['debug' => false]);
        $resolver = self::getContainer()->get(id: TypeResolver::class);
        \assert(assertion: $resolver instanceof TypeResolver);
        $inner = new SchemaBuilder(typeResolver: $resolver);
        $builder = new IndexedSchemaBuilder(inner: $inner);
        $build = $builder->getBuilder(name: 'public', query: 'PublicQuery', resettable: true);

        $first = $build();
        self::assertSame($first, $build());
        self::assertInstanceOf(PublicProjectType::class, $first->getType(name: 'Project'));

        $inner->reset();
        $resolver->reset();

        $rebuilt = $build();
        self::assertNotSame($first, $rebuilt);
        self::assertInstanceOf(PublicProjectType::class, $rebuilt->getType(name: 'Project'));
        self::assertNull($rebuilt->getType(name: 'AddCommentInput'));
    }

    public function testSameNameResolvesToTheReachableTypeWithoutScanningTheSchema(): void
    {
        self::bootKernel(options: ['debug' => false]);
        $executor = self::getContainer()->get(id: Executor::class);
        \assert(assertion: $executor instanceof Executor);
        foreach ([
            'public' => PublicProjectType::class,
            'preview' => PreviewProjectType::class,
            'internal' => InternalProjectType::class,
            'dev' => InternalProjectType::class,
        ] as $name => $expectedClass) {
            $schema = $executor->getSchema(name: $name);
            $config = $schema->getConfig();
            $loadAll = $config->types;
            $config->types = static function () use ($name) {
                self::fail("Looking up Project loaded every type in the {$name} schema.");
            };

            try {
                $result = $executor->execute(schemaName: $name, request: [
                    'query' => '{ nodes(ids: []) { ... on Project { id } } }',
                    'variables' => [],
                ]);
                self::assertSame(['data' => ['nodes' => []]], $result->toArray());
                self::assertInstanceOf($expectedClass, $schema->getType(name: 'Project'));
            } finally {
                $config->types = $loadAll;
            }
        }

        $loadPublicType = $executor->getSchema(name: 'public')->getConfig()->typeLoader;
        $loadInternalType = $executor->getSchema(name: 'internal')->getConfig()->typeLoader;
        self::assertNull($loadPublicType('ProposalOrder'));
        self::assertInstanceOf(AddCommentInputType::class, $loadInternalType('AddCommentInput'));
        self::assertNull($loadPublicType('AddCommentInput'));
        self::assertNull($loadInternalType('UnknownAliasForRegressionTest'));
    }
}
