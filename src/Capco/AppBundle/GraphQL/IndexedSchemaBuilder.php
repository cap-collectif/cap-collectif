<?php

namespace Capco\AppBundle\GraphQL;

use Overblog\GraphQLBundle\Definition\Builder\SchemaBuilder;
use Overblog\GraphQLBundle\Definition\Type\ExtensibleSchema;

final class IndexedSchemaBuilder
{
    public function __construct(private readonly SchemaBuilder $inner) {}

    /** @param string[] $types */
    public function getBuilder(string $name, ?string $query, ?string $mutation = null, ?string $subscription = null, array $types = []): \Closure
    {
        $build = $this->inner->getBuilder(name: $name, queryAlias: $query, mutationAlias: $mutation, subscriptionAlias: $subscription, types: $types);

        return static function () use ($build, $name): ExtensibleSchema {
            static $schema;
            if (null === $schema) {
                $schema = $build();
                if (is_file(filename: SchemaTypeAliasIndex::FILE)) {
                    $aliases = (require SchemaTypeAliasIndex::FILE)[$name] ?? [];
                    $config = $schema->getConfig();
                    $load = $config->typeLoader;
                    $config->typeLoader = static fn (string $type) => $load($aliases[$type] ?? $type);
                }
            }

            return $schema;
        };
    }
}
