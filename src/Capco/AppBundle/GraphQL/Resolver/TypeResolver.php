<?php

namespace Capco\AppBundle\GraphQL\Resolver;

use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Resolver\TypeResolver as OverblogTypeResolver;

class TypeResolver
{
    public function __construct(
        private readonly OverblogTypeResolver $typeResolver
    ) {}

    // TODO make a PR to add this method to overblog/GraphQLBundle
    public function getCurrentSchemaName(): string
    {
        $reflection = new \ReflectionClass(objectOrClass: $this->typeResolver);
        $property = $reflection->getProperty(name: 'currentSchemaName');
        $property->setAccessible(accessible: true);

        return $property->getValue(object: $this->typeResolver);
    }

    public function resolve(string $alias): ?Type
    {
        return $this->typeResolver->resolve(alias: $alias);
    }
}
