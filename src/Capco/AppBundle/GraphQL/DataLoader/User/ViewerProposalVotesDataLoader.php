<?php

namespace Capco\AppBundle\GraphQL\DataLoader\User;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\AbstractVoteRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Resolver\ProposalStepVotesResolver;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use DeepCopy\DeepCopy;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class ViewerProposalVotesDataLoader extends BatchDataLoader
{
    public bool $enableBatch = true;
    public bool $useElasticsearch = true;

    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalStepVotesResolver $helper,
        private readonly GlobalIdResolver $globalIdResolver,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache,
        private readonly AbstractVoteRepository $abstractVoteRepository,
        private readonly EntityManagerInterface $em,
        private readonly ParticipantHelper $participantHelper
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

    public function invalidate(User $user): void
    {
        $this->cache->invalidateTags([$user->getId()]);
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

        $connections = [];
        foreach ($keys as $key) {
            $connections[] = $this->resolve(user: $key['user'], args: $key['args']);
        }

        return $this->getPromiseAdapter()->createAll($connections);
    }

    public function getConnectionForStepAndUser(
        AbstractStep $step,
        User $user,
        Argument $args
    ): Connection {
        $field = $args->offsetGet(offset: 'orderBy')['field'];
        $direction = $args->offsetGet(offset: 'orderBy')['direction'];

        $this->em->getFilters()->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);

        if ($step instanceof CollectStep) {
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $this->proposalCollectVoteRepository
                ->getByAuthorAndStep(author: $user, step: $step, limit: $limit, offset: $offset, field: $field, direction: $direction)
                ->getIterator()
                ->getArrayCopy());
            $totalCount = $this->proposalCollectVoteRepository->countByAuthorAndStep(author: $user, step: $step);
        } elseif ($step instanceof SelectionStep) {
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $this->proposalSelectionVoteRepository
                ->getByAuthorAndStep(author: $user, step: $step, limit: $limit, offset: $offset, field: $field, direction: $direction)
                ->getIterator()
                ->getArrayCopy());
            $totalCount = $this->proposalSelectionVoteRepository->countByAuthorAndStep(
                author: $user,
                step: $step
            );
        } else {
            throw new \RuntimeException(message: 'Expected a proposal step got :' . $step::class);
        }
        $connection = $paginator->auto(args: $args, total: $totalCount);

        $creditsSpent = $this->helper->getSpentCreditsForContributor(contributor: $user, step: $step);
        $connection->{'creditsSpent'} = $creditsSpent;
        $connection->{'creditsLeft'} = $step->getBudget() - $creditsSpent;

        return $connection;
    }

    public function getConnectionForStepAndAnonUser(AbstractStep $step, Argument $args): ConnectionInterface
    {
        $field = $args->offsetGet(offset: 'orderBy')['field'];
        $direction = $args->offsetGet(offset: 'orderBy')['direction'];
        $token = $args->offsetGet(offset: 'token');
        $decodedToken = base64_decode(string: (string) $token);

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $token);
        } catch (ParticipantNotFoundException) {
            return ConnectionBuilder::empty(extraFields: [
                'creditsSpent' => 0,
                'creditsLeft' => $step->getBudget(),
            ]);
        }

        $this->em->getFilters()->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);

        if ($step instanceof CollectStep) {
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $this->proposalCollectVoteRepository
                ->getByTokenAndStep(step: $step, token: $decodedToken, limit: $limit, offset: $offset, field: $field, direction: $direction)
                ->getIterator()
                ->getArrayCopy());
            $totalCount = $this->proposalCollectVoteRepository->countByTokenAndStep(step: $step, token: $decodedToken);
        } elseif ($step instanceof SelectionStep) {
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $this->proposalSelectionVoteRepository
                ->getByTokenAndStep(step: $step, token: $decodedToken, limit: $limit, offset: $offset, field: $field, direction: $direction)
                ->getIterator()
                ->getArrayCopy());
            $totalCount = $this->proposalSelectionVoteRepository->countByTokenAndStep(
                step: $step,
                token: $decodedToken
            );
        } else {
            throw new \RuntimeException(message: 'Expected a proposal step got :' . $step::class);
        }

        $connection = $paginator->auto(args: $args, total: $totalCount);

        $creditsSpent = $this->helper->getSpentCreditsForContributor(contributor: $participant, step: $step);
        $connection->{'creditsSpent'} = $creditsSpent;
        $connection->{'creditsLeft'} = $step->getBudget() - $creditsSpent;

        return $connection;
    }

    protected function normalizeValue($value)
    {
        $copier = new DeepCopy(useCloneMethod: true);

        $connection = $copier->copy(object: $value);

        if ($connection) {
            foreach ($connection->getEdges() as $vote) {
                $vote->setNode($vote->getNode()->getId());
            }
        }

        return $connection;
    }

    protected function denormalizeValue($value)
    {
        if ($value) {
            foreach ($value->getEdges() as $vote) {
                $vote->setNode($this->abstractVoteRepository->find(id: $vote->getNode()));
            }
        }

        return $value;
    }

    protected function getCacheTag($key): array
    {
        return [$key['user']->getId()];
    }

    protected function serializeKey($key)
    {
        return [
            'userId' => $key['user'] ? $key['user']->getId() : null,
            'args' => $key['args']->getArrayCopy(),
        ];
    }

    private function resolve(?User $user, Argument $args): ConnectionInterface
    {
        try {
            $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $args->offsetGet(offset: 'stepId'), userOrAnon: $user);

            if (!$step) {
                return ConnectionBuilder::empty();
            }

            if (!$user && !$args->offsetGet(offset: 'token')) {
                return ConnectionBuilder::empty(extraFields: [
                    'creditsSpent' => 0,
                    'creditsLeft' => $step->getBudget(),
                ]);
            }

            if (!$user && $args->offsetGet(offset: 'token')) {
                return $this->getConnectionForStepAndAnonUser(step: $step, args: $args);
            }

            return $this->getConnectionForStepAndUser(step: $step, user: $user, args: $args);
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            throw new \RuntimeException(message: $exception->getMessage());
        }
    }
}
