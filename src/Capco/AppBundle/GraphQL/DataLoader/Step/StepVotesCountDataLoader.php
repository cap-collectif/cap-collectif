<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Step;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Search\VoteSearch;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class StepVotesCountDataLoader extends BatchDataLoader
{
    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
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

    public function invalidate(AbstractStep $step): void
    {
        $this->cache->invalidateTags([$step->getId()]);
    }

    public function all(array $keys)
    {
        $collectSteps = [];
        $selectionSteps = [];

        foreach ($keys as $key) {
            if (true !== $key['anonymous'] || !$key['onlyAccounted']) {
                continue;
            }
            $step = $key['step'];
            if ($step instanceof CollectStep) {
                $collectSteps[] = $step->getId();
            } elseif ($step instanceof SelectionStep) {
                $selectionSteps[] = $step->getId();
            }
        }

        $counts = ($collectSteps ? $this->proposalCollectVoteRepository->countDistinctParticipantPublishedVotesBySteps(stepIds: $collectSteps, onlyAccounted: true) : [])
            + ($selectionSteps ? $this->proposalSelectionVoteRepository->countDistinctParticipantPublishedVotesBySteps(stepIds: $selectionSteps, onlyAccounted: true) : []);

        $connections = [];
        foreach ($keys as $index => $key) {
            $step = $key['step'];
            if (true === $key['anonymous'] && $key['onlyAccounted'] && ($step instanceof CollectStep || $step instanceof SelectionStep)) {
                $connections[$index] = (int) ($counts[$step->getId()] ?? 0);

                continue;
            }

            $connections[$index] = $this->resolve(
                step: $step,
                onlyAccounted: $key['onlyAccounted'],
                anonymous: $key['anonymous']
            );
        }

        return $this->getPromiseAdapter()->createAll($connections);
    }

    public function resolve(AbstractStep $step, bool $onlyAccounted, ?bool $anonymous = null): int
    {
        if ($step instanceof CollectStep) {
            if ($anonymous) {
                return $this->proposalCollectVoteRepository->countDistinctParticipantPublishedCollectVoteByStep(step: $step, onlyAccounted: $onlyAccounted);
            }

            return $this->proposalCollectVoteRepository->countPublishedCollectVoteByStep(
                step: $step,
                onlyAccounted: $onlyAccounted
            );
        }

        if ($step instanceof SelectionStep) {
            if ($anonymous) {
                return $this->proposalSelectionVoteRepository->countDistinctParticipantPublishedCollectVoteByStep(step: $step, onlyAccounted: $onlyAccounted);
            }

            return $this->proposalSelectionVoteRepository->countPublishedSelectionVoteByStep(
                step: $step,
                onlyAccounted: $onlyAccounted
            );
        }

        if ($step instanceof DebateStep) {
            return $this->voteSearch->countStepVotes(step: $step, filters: compact(var_name: 'anonymous'), limit: 0);
        }

        throw new \RuntimeException(message: 'Access denied');
    }

    protected function getCacheTag($key): array
    {
        return [$key['step']->getId()];
    }

    protected function serializeKey($key): array
    {
        return [
            'stepId' => $key['step']->getId(),
            'onlyAccounted' => $key['onlyAccounted'],
            'anonymous' => $key['anonymous'],
        ];
    }
}
