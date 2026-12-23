<?php

namespace Capco\AppBundle\GraphQL;

use Overblog\GraphQLBundle\Definition\Builder\SchemaBuilder;
use Overblog\GraphQLBundle\Definition\Type\ExtensibleSchema;

final class IndexedSchemaBuilder
{
    public function __construct(private readonly SchemaBuilder $inner) {}

    /** @param string[] $types */
    public function getBuilder(
        string $name,
        ?string $query,
        ?string $mutation = null,
        ?string $subscription = null,
        array $types = [],
        bool $resettable = false
    ): \Closure {
        $build = $this->inner->getBuilder(
            name: $name,
            queryAlias: $query,
            mutationAlias: $mutation,
            subscriptionAlias: $subscription,
            types: $types,
            resettable: $resettable
        );

        return static function () use ($build, $name): ExtensibleSchema {
            // Overblog owns the schema lifetime. Wrap each instance's loader only once.
            static $configured;
            $schema = $build();
            if ($configured?->get() === $schema) {
                return $schema;
            }

            $configured = \WeakReference::create(object: $schema);
            $config = $schema->getConfig();
            $index = is_file(filename: SchemaTypeAliasIndex::FILE) ? require SchemaTypeAliasIndex::FILE : [];
            if (!isset($index[$name])) {
                // Without the index, let Webonyx discover types in this schema only.
                $config->setTypeLoader(typeLoader: null);

                return $schema;
            }

            $aliases = $index[$name];
            $load = $config->typeLoader;
            $config->setTypeLoader(
                typeLoader: static fn (string $type) => isset($aliases[$type]) ? $load($aliases[$type]) : null
            );

            return $schema;
        };
    }
}
