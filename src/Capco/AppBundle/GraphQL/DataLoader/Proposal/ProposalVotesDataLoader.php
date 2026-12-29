<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Proposal;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\GraphQL\ExtraFieldsConnection;
use Capco\AppBundle\Search\VoteSearch;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class ProposalVotesDataLoader extends BatchDataLoader
{
    public bool $useElasticsearch = true;

    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        private readonly VoteSearch $voteSearch,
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

    public function invalidate(Proposal $proposal): void
    {
        $this->cache->invalidateTags([$proposal->getId()]);
    }

    public function all(array $keys)
    {
        if ($this->debug) {
            $mappedKeys = [];

            foreach ($keys as $index => $key) {
                $mappedKeys[$index] = $this->serializeKey(key: $key);
            }

            $this->logger->info(
                message: __METHOD__
                    . 'called for keys : '
                    . var_export(
                        value: $mappedKeys,
                        return: true
                    )
            );
        }
        $connections = $this->resolveBatch(keys: $keys);

        return $this->getPromiseAdapter()->createAll($connections);
    }

    protected function serializeKey($key): array
    {
        return [
            'proposalId' => $key['proposal']->getId(),
            'stepId' => isset($key['step']) ? $key['step']->getId() : null,
            'visibleStepIds' => $key['visibleStepIds'] ?? null,
            'args' => $key['args']->getArrayCopy(),
            'includeUnpublished' => $key['includeUnpublished'],
            'includeNotAccounted' => $key['includeNotAccounted'],
        ];
    }

    /**
     * @return array<ConnectionInterface>
     */
    private function resolveBatch(array $keys): array
    {
        $paginatedResults = $this->voteSearch->searchProposalVotes(keys: $keys);

        return $this->transformPaginatedResultstoConnections(paginatedResults: $paginatedResults, keys: $keys);
    }

    /**
     * @return array<ConnectionInterface>
     */
    private function transformPaginatedResultstoConnections(
        array $paginatedResults,
        array $keys
    ): array {
        $connections = [];
        if (!empty($paginatedResults)) {
            $index = 0;
            foreach ($keys as $i => $key) {
                $paginator = new ElasticsearchPaginator(fetcher: static fn (?string $cursor, int $limit) => $paginatedResults[$index]);
                $connections[$i] = $paginator->auto(args: $key['args']);
                if (isset($paginatedResults[$index], $paginatedResults[$index]->totalPointsCount)) {
                    $edges = $connections[$i]->getEdges();
                    $connections[$i] = new ExtraFieldsConnection(
                        edges: \is_array(value: $edges) ? $edges : iterator_to_array(iterator: $edges, preserve_keys: false),
                        pageInfo: $connections[$i]->getPageInfo()
                    );
                    $connections[$i]->setTotalCount(totalCount: $paginatedResults[$index]->getTotalCount());
                    $connections[$i]->{'totalPointsCount'}
                        = $paginatedResults[$index]->totalPointsCount;
                }
                ++$index;
            }
        }

        return $connections;
    }
}
