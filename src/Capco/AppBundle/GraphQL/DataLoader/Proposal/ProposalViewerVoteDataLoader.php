<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Proposal;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class ProposalViewerVoteDataLoader extends BatchDataLoader
{
    private bool $batch = true;

    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly GlobalIdResolver $globalIdResolver,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache,
        private readonly EntityManagerInterface $em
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

        if (!$this->batch) {
            $results = [];
            foreach ($keys as $key) {
                $this->logger->info(
                    message: __METHOD__ . ' called with ' . json_encode(value: $this->serializeKey(key: $key))
                );

                $results[] = $this->resolveWithoutbatching(
                    proposal: $key['proposal'],
                    stepId: $key['stepId'],
                    user: $key['user']
                );
            }

            return $this->getPromiseAdapter()->createAll($results);
        }

        $stepId = $keys[0]['stepId'];
        $user = $keys[0]['user'];
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $user);

        if (!$step) {
            // TODO fixme https://github.com/cap-collectif/platform/issues/7016
            if (!empty($stepId)) {
                $this->logger->error(message: 'Please provide a valid stepId argument.');
            }

            return $this->getPromiseAdapter()->createAll(array_fill_keys(keys: array_keys(array: $keys), value: null));
        }

        $repo = null;
        if ($step instanceof CollectStep) {
            $repo = $this->proposalCollectVoteRepository;
        } elseif ($step instanceof SelectionStep) {
            $repo = $this->proposalSelectionVoteRepository;
        } else {
            $this->logger->error(message: 'Please provide a Collect or Selection step');

            return $this->getPromiseAdapter()->createAll(array_fill_keys(keys: array_keys(array: $keys), value: null));
        }

        $batchProposalIds = [];

        foreach ($keys as $index => $key2) {
            $batchProposalIds[$index] = $key2['proposal']->getId();
        }

        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }
        $votes = $repo->getByProposalIdsAndStepAndUser(ids: $batchProposalIds, step: $step, author: $user);
        $this->em->getFilters()->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);

        $transform = function ($key) use ($votes) {
            $found = array_values(
                array: array_filter(array: $votes, callback: fn ($vote) => $vote->getProposal()->getId() === $key['proposal']->getId())
            );

            return $found[0] ?? null;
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
            'stepId' => $key['stepId'],
            'user' => $key['user']->getId(),
        ];
    }

    private function resolveWithoutbatching(
        Proposal $proposal,
        string $stepId,
        $user
    ): ?AbstractVote {
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $user);

        if ($step instanceof CollectStep) {
            return $this->proposalCollectVoteRepository->getByProposalAndStepAndUser(
                proposal: $proposal,
                step: $step,
                author: $user
            );
        }
        if ($step instanceof SelectionStep) {
            return $this->proposalSelectionVoteRepository->getByProposalAndStepAndUser(
                proposal: $proposal,
                step: $step,
                author: $user
            );
        }

        return null;
    }
}
