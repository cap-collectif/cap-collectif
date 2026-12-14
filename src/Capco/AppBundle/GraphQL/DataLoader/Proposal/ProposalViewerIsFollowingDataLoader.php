<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Proposal;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\Repository\FollowerRepository;
use GraphQL\Executor\Promise\Promise;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class ProposalViewerIsFollowingDataLoader extends BatchDataLoader
{
    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        private readonly FollowerRepository $followerRepository,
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

    public function all(array $keys): Promise
    {
        if ($this->debug) {
            $mappedKeys = [];

            foreach ($keys as $index => $key2) {
                $mappedKeys[$index] = $this->serializeKey(key: $key2);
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

        $user = $keys[0]['viewer'];
        $batchProposalIds = [];

        foreach ($keys as $index => $key2) {
            $batchProposalIds[$index] = $key2['proposal']->getId();
        }

        $followers = $this->followerRepository->getByProposalIdsAndUser(ids: $batchProposalIds, user: $user);
        $transform = function ($key) use ($followers) {
            $found = array_values(
                array: array_filter(array: $followers, callback: fn ($follower) => $follower->getProposal()->getId() === $key['proposal']->getId())
            );

            return isset($found[0]);
        };

        $results = [];

        foreach ($keys as $index => $key2) {
            $results[$index] = $transform(key: $key2);
        }

        return $this->getPromiseAdapter()->createAll($results);
    }

    protected function getCacheTag($key): array
    {
        return [$key['proposal']->getId()];
    }

    protected function serializeKey($key): array
    {
        return [
            'proposalId' => $key['proposal']->getId(),
            'viewerId' => $key['viewer']->getId(),
        ];
    }
}
