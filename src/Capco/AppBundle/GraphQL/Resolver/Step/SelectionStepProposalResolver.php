<?php

namespace Capco\AppBundle\GraphQL\Resolver\Step;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Search\ProposalSearch;
use Capco\AppBundle\Search\Search;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class SelectionStepProposalResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalSearch $proposalSearch,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(
        SelectionStep $selectionStep,
        Argument $args,
        $viewer,
        RequestStack $request
    ): ConnectionInterface {
        $filters = [];
        [
            $term,
            $ordersBy,
            $filters['district'],
            $filters['theme'],
            $filters['types'],
            $filters['category'],
            $filters['status'],
            $filters['trashedStatus'],
            $filters['progressStatus'],
            $filters['selectionStep'],
            $filters['excludeViewerVotes'],
            $filters['geoBoundingBox'],
            $filters['state'],
            $filters['reference'],
        ] = [
            $args->offsetGet(offset: 'term'),
            $args->offsetGet(offset: 'orderBy'),
            $args->offsetGet(offset: 'district'),
            $args->offsetGet(offset: 'theme'),
            $args->offsetGet(offset: 'userType'),
            $args->offsetGet(offset: 'category'),
            $args->offsetGet(offset: 'status'),
            $args->offsetGet(offset: 'trashedStatus'),
            $args->offsetGet(offset: 'progressStatus'),
            $selectionStep->getId(),
            $args->offsetGet(offset: 'excludeViewerVotes'),
            $args->offsetGet(offset: 'geoBoundingBox'),
            $args->offsetGet(offset: 'state'),
            $args->offsetGet(offset: 'reference'),
        ];

        $emptyConnection = ConnectionBuilder::empty(extraFields: ['fusionCount' => 0]);

        // Viewer is asking for unpublished proposals
        if (true === $args->offsetGet(offset: 'includeUnpublishedOnly')) {
            return $emptyConnection;
        }

        if (null !== $args->offsetGet(offset: 'analysts')) {
            $analysts = [];
            foreach ($args->offsetGet(offset: 'analysts') as $analyst) {
                $analysts[] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $analyst)['id'];
            }
            $filters['analysts'] = $analysts;
        }
        if (null !== $args->offsetGet(offset: 'supervisor')) {
            $filters['supervisor'] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $args->offsetGet(offset: 'supervisor'))[
                'id'
            ];
        }
        if (null !== $args->offsetGet(offset: 'decisionMaker')) {
            $filters['decisionMaker'] = GlobalIdResolver::getDecodedId(
                uuidOrGlobalId: $args->offsetGet(offset: 'decisionMaker')
            )['id'];
        }

        try {
            $orders = [];

            foreach ($ordersBy as $key => $order) {
                $orders[$key] = ProposalSearch::findOrderFromFieldAndDirection(field: $order['field'], direction: $order['direction']);
            }

            $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
                $filters,
                $term,
                $viewer,
                $request,
                $orders
            ) {
                $seed = Search::generateSeed(requestStack: $request, viewer: $viewer);

                return $this->proposalSearch->searchProposals(
                    limit: $limit,
                    providedFilters: $filters,
                    seed: $seed,
                    cursor: $cursor,
                    term: $term,
                    orders: $orders
                );
            });

            $connection = $paginator->auto(args: $args);
            $connection->{'fusionCount'} = 0;

            return $connection;
        } catch (\RuntimeException $exception) {
            $this->logger->critical(message: __METHOD__ . ' : ' . $exception->getMessage());

            return $emptyConnection;
        }
    }
}
