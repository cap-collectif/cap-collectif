<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Search\ContributionSearch;
use Capco\AppBundle\Search\Search;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;
use Symfony\Component\HttpFoundation\RequestStack;

class UserContributionResolver implements ContainerAwareInterface, QueryInterface
{
    use ContainerAwareTrait;

    public function __construct(
        private readonly ContributionSearch $contributionSearch
    ) {}

    public function __invoke(
        User $user,
        Argument $args,
        $viewer,
        RequestStack $request,
        ?\ArrayObject $context = null
    ): ConnectionInterface {
        if (!$args) {
            $args = new Argument(rawArguments: ['first' => 0]);
        }

        [$type, $contribuableId, $includeTrashed, $field, $direction] = [
            $args->offsetGet(offset: 'type'),
            $args->offsetGet(offset: 'contribuableId'),
            $args->offsetGet(offset: 'includeTrashed'),
            $args->offsetGet(offset: 'orderBy')['field'],
            $args->offsetGet(offset: 'orderBy')['direction'],
        ];

        $order = ContributionSearch::findOrderFromFieldAndDirection(field: $field, direction: $direction);
        $seed = Search::generateSeed(requestStack: $request, viewer: $viewer);

        $paginator = new ElasticsearchPaginator(fetcher: fn (?string $cursor, int $limit) => $this->contributionSearch->getUserContributions(
            user: $user,
            limit: $limit,
            order: $order,
            seed: $seed,
            contribuableId: $contribuableId,
            type: $type,
            cursor: $cursor,
            filters: [],
            includeTrashed: $includeTrashed,
            viewer: $viewer,
            context: $context
        ));

        return $paginator->auto(args: $args);
    }
}
