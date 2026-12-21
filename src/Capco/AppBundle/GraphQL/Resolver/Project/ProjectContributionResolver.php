<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Search\ContributionSearch;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class ProjectContributionResolver implements QueryInterface
{
    public function __construct(
        protected ContributionSearch $contributionSearch,
        private readonly RedisCache $cache
    ) {}

    public function __invoke(Project $project, ?Argument $args = null, mixed $viewer = null, ?\ArrayObject $context = null): ConnectionInterface
    {
        if (!$args) {
            $args = new Arg(rawArguments: ['first' => 0]);
        }
        $totalCount = 0;
        $isInternalProject = !$project->isExternal();
        if ($isInternalProject) {
            $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
                &$totalCount,
                $project,
                $args,
                $viewer,
                $context
            ) {
                $filters = [];
                if ($args->offsetExists(offset: 'orderBy')) {
                    $field = $args->offsetGet(offset: 'orderBy')['field'];
                    $direction = $args->offsetGet(offset: 'orderBy')['direction'];
                    $order = ContributionSearch::findOrderFromFieldAndDirection(field: $field, direction: $direction);
                } else {
                    $order = 'last';
                }

                if ('REPLY_ANONYMOUS' === $args->offsetGet(offset: 'type')) {
                    $filters['_type'] = ['replyAnonymous'];
                } else {
                    $filters['_type'] = $args->offsetGet(offset: 'type')
                        ? [
                            \call_user_func(callback: [
                                ContributionSearch::CONTRIBUTION_TYPE_CLASS_MAPPING[
                                    $args->offsetGet(offset: 'type')
                                ],
                                'getElasticsearchTypeName',
                            ]),
                        ]
                        : null;
                }

                if (0 !== $limit || null !== $cursor) {
                    $response = $this->contributionSearch->getContributionsByProject(
                        projectId: $project->getId(),
                        order: $order,
                        filters: $filters,
                        limit: $limit,
                        cursor: $cursor,
                        viewer: $viewer,
                        context: $context
                    );
                }

                $count = $this->contributionSearch->getContributionsByProject(
                    projectId: $project->getId(),
                    order: $order,
                    filters: $filters,
                    limit: 0,
                    cursor: null,
                    viewer: $viewer,
                    context: $context,
                    countAll: true
                );
                $totalCount = $count->getTotalCount();

                return $response ?? $count;
            });
            $connection = $paginator->auto(args: $args);
        } else {
            $paginator = new Paginator(fetcher: static function () use (&$totalCount, $project) {
                $totalCount = $project->getExternalContributionsCount() ?? 0;

                return [];
            });
            $connection = $paginator->auto(args: $args, total: $totalCount);
        }
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }

    /** @param list<string> $objectTypes */
    public function getTotalContributionsCountsByTypes(string $projectId, array $objectTypes): array
    {
        $cacheKey = 'totalContributionsCounts-' . $projectId;
        $cachedTotalContributionCount = $this->cache->getItem(key: $cacheKey);

        if ($cachedTotalContributionCount->isHit()) {
            return $cachedTotalContributionCount->get();
        }

        $counters = [];
        $response = $this->contributionSearch
            ->getContributionsCountsByProject(projectId: $projectId, objectTypes: $objectTypes)
            ->getAggregation(name: 'contributionsCountsByType')
        ;
        foreach ($objectTypes as $objectType) {
            $counters[$objectType] = 0;
            foreach ($response['buckets'] as $bucket) {
                if ($bucket['key'] === $objectType) {
                    $counters[$objectType] = $bucket['doc_count'];
                }
            }
        }

        $cachedTotalContributionCount->set(value: $counters)->expiresAfter(time: RedisCache::ONE_MINUTE);
        $this->cache->save(item: $cachedTotalContributionCount);

        return $counters;
    }
}
