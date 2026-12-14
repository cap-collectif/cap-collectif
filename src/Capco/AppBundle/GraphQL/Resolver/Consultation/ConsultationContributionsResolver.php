<?php

namespace Capco\AppBundle\GraphQL\Resolver\Consultation;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Search\ContributionSearch;
use Capco\AppBundle\Search\Search;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class ConsultationContributionsResolver implements QueryInterface
{
    public function __construct(
        private readonly ContributionSearch $contributionSearch
    ) {}

    public function __invoke(
        Consultation $consultation,
        Argument $args,
        $viewer,
        RequestStack $request
    ): ConnectionInterface {
        $includeTrashed = $args->offsetGet(offset: 'includeTrashed');
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $consultation,
            $includeTrashed,
            $args,
            $viewer,
            $request
        ) {
            $field = $args->offsetGet(offset: 'orderBy')['field'];
            $direction = $args->offsetGet(offset: 'orderBy')['direction'];
            $order = ContributionSearch::findOrderFromFieldAndDirection(field: $field, direction: $direction);
            $seed = Search::generateSeed(requestStack: $request, viewer: $viewer);

            return $this->contributionSearch->getContributionsByConsultation(
                consultationId: $consultation->getId(),
                order: $order,
                seed: $seed,
                limit: $limit,
                cursor: $cursor,
                includeTrashed: $includeTrashed
            );
        });

        return $paginator->auto(args: $args);
    }
}
