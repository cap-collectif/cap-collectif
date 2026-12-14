<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Step;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\GraphQL\Resolver\Step\CollectStepProposalCountResolver;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\AppBundle\Repository\SourceRepository;
use Capco\AppBundle\Search\ReplySearch;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class StepContributionsDataLoader extends BatchDataLoader
{
    protected $opinionRepository;
    protected $sourceRepository;
    protected $argumentRepository;
    protected $opinionVersionRepository;
    protected $proposalCountResolver;
    protected $proposalCollectVoteRepository;
    protected $replyRepository;

    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        string $cachePrefix,
        int $cacheTtl,
        OpinionRepository $opinionRepository,
        SourceRepository $sourceRepository,
        ArgumentRepository $argumentRepository,
        OpinionVersionRepository $opinionVersionRepository,
        CollectStepProposalCountResolver $proposalCountResolver,
        private readonly ReplySearch $replySearch,
        ReplyRepository $replyRepository,
        ProposalCollectVoteRepository $proposalCollectVoteRepository,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache
    ) {
        $this->opinionRepository = $opinionRepository;
        $this->sourceRepository = $sourceRepository;
        $this->argumentRepository = $argumentRepository;
        $this->opinionVersionRepository = $opinionVersionRepository;
        $this->proposalCountResolver = $proposalCountResolver;
        $this->proposalCollectVoteRepository = $proposalCollectVoteRepository;
        $this->replyRepository = $replyRepository;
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
        $this->invalidateAll();
    }

    public function all(array $keys): Promise
    {
        $results = [];

        foreach ($keys as $key) {
            $results[] = $this->resolveWithoutBatch(step: $key['step'], args: $key['args']);
        }

        return $this->getPromiseAdapter()->createAll($results);
    }

    protected function serializeKey($key)
    {
        return [
            'stepId' => $key['step']->getId(),
            'args' => $key['args']->getArrayCopy(),
        ];
    }

    private function resolveWithoutBatch(AbstractStep $step, Argument $args): ConnectionInterface
    {
        $totalCount = 0;
        if ($step instanceof ConsultationStep) {
            $totalCount += $this->opinionRepository->countPublishedContributionsByStep($step);
            $totalCount += $this->opinionRepository->countTrashedContributionsByStep($step);

            $totalCount += $this->argumentRepository->countPublishedArgumentsByStep($step);
            $totalCount += $this->argumentRepository->countTrashedArgumentsByStep($step);

            $totalCount += $this->opinionVersionRepository->countPublishedOpinionVersionByStep(
                $step
            );
            $totalCount += $this->opinionVersionRepository->countTrashedOpinionVersionByStep($step);

            $totalCount += $this->sourceRepository->countPublishedSourcesByStep($step);
            $totalCount += $this->sourceRepository->countTrashedSourcesByStep($step);
        } elseif ($step instanceof CollectStep) {
            $totalCount += $this->proposalCountResolver->__invoke($step);
        // We do not account votes as a contribution, maybe this will change
        // $totalCount += $this->proposalCollectVoteRepository->countPublishedCollectVoteByStep(
        //     $step
        // );
        } elseif ($step instanceof QuestionnaireStep && $step->getQuestionnaire()?->canDisplay()) {
            $totalCount += $this->replySearch
                ->getRepliesByStep(stepId: $step->getId(), filters: ['published' => true, 'draft' => false], limit: 0, cursor: null)
                ->getTotalCount()
            ;
        }

        $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => []);

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
