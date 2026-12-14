<?php

namespace Capco\AppBundle\GraphQL\Resolver\Opinion;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\VersionOrderField;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Search\Search;
use Capco\AppBundle\Search\VersionSearch;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Symfony\Component\HttpFoundation\RequestStack;

class OpinionVersionsResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly VersionSearch $versionSearch
    ) {}

    public function __invoke(
        Opinion $opinion,
        ?Argument $args = null,
        $viewer = null,
        ?RequestStack $request = null,
        ?\ArrayObject $context = null
    ): Connection {
        if (!$args) {
            $args = new Argument(rawArguments: [
                'first' => 0,
                'orderBy' => [
                    'field' => VersionOrderField::PUBLISHED_AT,
                    'direction' => OrderDirection::DESC,
                ],
            ]);
        }
        $this->protectArguments(args: $args);

        $isACLDisabled = $this->isACLDisabled(context: $context);
        $field = $args->offsetGet(offset: 'orderBy')['field'];
        $direction = $args->offsetGet(offset: 'orderBy')['direction'];
        $order = VersionSearch::findOrderFromFieldAndDirection(field: $field, direction: $direction);

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $opinion,
            $viewer,
            $request,
            $isACLDisabled,
            $order
        ) {
            $seed = Search::generateSeed(requestStack: $request, viewer: $viewer);

            return $this->versionSearch->getByCriteriaOrdered(
                filters: [
                    'opinion.id' => $opinion->getId(),
                ],
                order: $order,
                limit: $limit,
                cursor: $cursor,
                viewer: $viewer,
                seed: $seed,
                isACLDisabled: $isACLDisabled
            );
        });

        return $paginator->auto(args: $args);
    }
}
