<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\GraphQL\QueryAnalyzer;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use GraphQL\Type\Definition\ResolveInfo;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class QueryNodeResolver implements QueryInterface
{
    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly QueryAnalyzer $queryAnalyzer
    ) {}

    public function __invoke(string $id, $viewer, \ArrayObject $context, ResolveInfo $resolveInfo)
    {
        $this->queryAnalyzer->analyseQuery(resolveInfo: $resolveInfo);

        return $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer, context: $context);
    }
}
