<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Project;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\Search\ProposalSearch;
use Capco\UserBundle\Entity\User;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class ProjectProposalsDataLoader extends BatchDataLoader
{
    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        private readonly ProposalSearch $proposalSearch,
        RedisTagCache $cache,
        LoggerInterface $logger,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache
    ) {
        parent::__construct(
            batchFunction: $this->all(...),
            promiseFactory: $promiseFactory,
            logger: $logger,
            cache: $cache,
            cachePrefix: $cachePrefix,
            cacheTtl: $cacheTtl,
            debug: $debug,
            collector: $collector,
            stopwatch: $stopwatch,
            enableCache: $enableCache
        );
    }

    public function invalidate(Project $project): void
    {
        $this->invalidateAll();
    }

    public function all(array $keys): Promise
    {
        $results = [];

        foreach ($keys as $key) {
            $results[] = $this->resolveWithoutBatch(project: $key['project'], args: $key['args'], viewer: $key['viewer']);
        }

        return $this->getPromiseAdapter()->createAll($results);
    }

    protected function serializeKey($key)
    {
        return [
            'projectId' => $key['project']->getId(),
            'moderationVisibilityVersion' => 1,
            'args' => $key['args']->getArrayCopy(),
            'viewer' => $key['viewer'] ? $key['viewer']->getId() : null,
            'viewerIsAdmin' => $key['viewer'] instanceof User && $key['viewer']->isAdmin(),
        ];
    }

    private function resolveWithoutBatch(
        Project $project,
        Argument $args,
        $viewer
    ): ConnectionInterface {
        [
            $providedFilters['term'],
            $providedFilters['state'],
            $providedFilters['step'],
            $providedFilters['category'],
            $providedFilters['status'],
            $providedFilters['district'],
            $providedFilters['trashedStatus'],
            $providedFilters['theme'],
            $ordersBy,
            $isExporting,
        ] = [
            $args->offsetGet(offset: 'term'),
            $args->offsetGet(offset: 'state'),
            $args->offsetGet(offset: 'step'),
            $args->offsetGet(offset: 'category'),
            $args->offsetGet(offset: 'status'),
            $args->offsetGet(offset: 'district'),
            $args->offsetGet(offset: 'trashedStatus'),
            $args->offsetGet(offset: 'theme'),
            $args->offsetGet(offset: 'orderBy'),
            $args->offsetGet(offset: 'includeUnpublished'),
        ];

        if (!$isExporting) {
            if (!$viewer instanceof User || (!$viewer->isAdmin() && (!$viewer->getOrganizationId() || ($project->isPublic() && !$project->getFirstCollectStep()?->isPrivate())))) {
                $providedFilters['visible'] = true;
            }
        }

        $orders = [];

        foreach ($ordersBy as $key => $order) {
            $orders[$key] = ProposalSearch::findOrderFromFieldAndDirection(field: $order['field'], direction: $order['direction']);
        }

        $paginator = new ElasticsearchPaginator(fetcher: fn (?string $cursor, int $limit) => $this->proposalSearch->searchProposalsByProject(
            project: $project,
            order: $orders[0],
            providedFilters: $providedFilters,
            limit: $limit,
            cursor: $cursor
        ));

        return $paginator->auto(args: $args);
    }
}
