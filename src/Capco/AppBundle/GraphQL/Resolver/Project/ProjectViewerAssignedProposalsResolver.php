<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Search\ProposalSearch;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class ProjectViewerAssignedProposalsResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly ProposalSearch $proposalSearch
    ) {}

    public function __invoke(Project $project, Arg $args, $viewer): ConnectionInterface
    {
        $this->preventNullableViewer(viewer: $viewer);

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $args,
            $viewer,
            $project
        ) {
            $filters = [];
            $state = null;

            if ($args->offsetExists(offset: 'district')) {
                $filters['district'] = $args->offsetGet(offset: 'district');
            }
            if ($args->offsetExists(offset: 'analysts') && null !== $args->offsetGet(offset: 'analysts')) {
                $analysts = [];
                foreach ($args->offsetGet(offset: 'analysts') as $analyst) {
                    $analysts[] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $analyst)['id'];
                }
                $filters['analysts'] = $analysts;
            }
            if ($args->offsetExists(offset: 'supervisor') && null !== $args->offsetGet(offset: 'supervisor')) {
                $filters['supervisor'] = GlobalIdResolver::getDecodedId(
                    uuidOrGlobalId: $args->offsetGet(offset: 'supervisor')
                )['id'];
            }
            if (
                $args->offsetExists(offset: 'decisionMaker')
                && null !== $args->offsetGet(offset: 'decisionMaker')
            ) {
                $filters['decisionMaker'] = GlobalIdResolver::getDecodedId(
                    uuidOrGlobalId: $args->offsetGet(offset: 'decisionMaker')
                )['id'];
            }
            if ($args->offsetExists(offset: 'category')) {
                $filters['category'] = $args->offsetGet(offset: 'category');
            }
            if ($args->offsetExists(offset: 'state')) {
                $state = $args->offsetGet(offset: 'state');
            }
            if ($args->offsetExists(offset: 'theme')) {
                $filters['theme'] = $args->offsetGet(offset: 'theme');
            }
            if ($args->offsetExists(offset: 'term')) {
                $filters['term'] = $args->offsetGet(offset: 'term');
            }
            [$direction, $field] = [
                $args->offsetGet(offset: 'orderBy')['direction'],
                $args->offsetGet(offset: 'orderBy')['field'],
            ];
            $order = ProposalSearch::findOrderFromFieldAndDirection(field: $field, direction: $direction);

            return $this->proposalSearch->searchProposalAssignedToViewer(
                projectId: $project->getId(),
                viewerId: $viewer->getId(),
                providedFilters: $filters,
                order: $order,
                state: $state,
                limit: $limit,
                cursor: $cursor
            );
        });

        return $paginator->auto(args: $args);
    }
}
