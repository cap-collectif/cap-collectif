<?php

namespace Capco\AppBundle\GraphQL\Resolver\Section;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Search\OpinionSearch;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class SectionContributionRelayResolver implements QueryInterface
{
    public function __construct(
        private readonly OpinionSearch $opinionSearch
    ) {}

    public function __invoke(OpinionType $section, Arg $args, $viewer): ConnectionInterface
    {
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $section,
            $args,
            $viewer
        ) {
            $field = $args->offsetGet(offset: 'orderBy')['field'];
            $direction = $args->offsetGet(offset: 'orderBy')['direction'];
            $filters = [];

            if ($args->offsetExists(offset: 'step')) {
                $filters['step.id'] = $args->offsetGet(offset: 'step');
            }
            $filters['trashed'] = $args->offsetGet(offset: 'trashed');
            $filters['type.id'] = $section->getId();

            $order = OpinionSearch::findOrderFromFieldAndDirection(field: $field, direction: $direction);

            return $this->opinionSearch->getByCriteriaOrdered(
                filters: $filters,
                order: $order,
                limit: $limit,
                cursor: $cursor,
                viewer: $viewer
            );
        });

        return $paginator->auto(args: $args);
    }
}
