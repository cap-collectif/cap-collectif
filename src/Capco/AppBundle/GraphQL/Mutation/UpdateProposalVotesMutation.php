<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\DataLoader\User\ViewerProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class UpdateProposalVotesMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly AbstractStepRepository $stepRepo,
        private readonly ViewerProposalVotesDataLoader $viewerProposalVotesDataLoader,
        private readonly LoggerInterface $logger,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ProposalVoteAccountHandler $proposalVoteAccountHandler,
        private readonly Indexer $indexer,
        private readonly ConnectionBuilderInterface $connectionBuilder
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $stepId = $input->offsetGet(offset: 'step');
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer);
        if (!$step) {
            throw new UserError(message: sprintf('Unknown step with id "%s"', $stepId));
        }
        $votesInput = $input->offsetGet(offset: 'votes');

        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        if ($step instanceof SelectionStep) {
            $votes = $this->proposalSelectionVoteRepository
                ->getByAuthorAndStep(author: $viewer, step: $step, limit: -1, offset: 0)
                ->getIterator()
            ;
        } elseif ($step instanceof CollectStep) {
            $votes = $this->proposalCollectVoteRepository
                ->getByAuthorAndStep(author: $viewer, step: $step, limit: -1, offset: 0)
                ->getIterator()
            ;
        } else {
            throw new UserError(message: sprintf('Not good step with id "%s"', $stepId));
        }

        /** @var AbstractVote $vote */
        foreach ($votes as $key => $vote) {
            $voteInput = null;
            foreach ($votesInput as $currentInput) {
                if ((int) $vote->getId() === (int) $currentInput['id']) {
                    $voteInput = $currentInput;
                }
            }
            if ($voteInput) {
                $vote->setPrivate($voteInput['anonymous']);
                if ($step->canContribute(user: $viewer) && $step->isVotesRanking()) {
                    $vote->setPosition(array_search(needle: $voteInput, haystack: $votesInput, strict: true));
                }
            } else {
                if (!$step->canContribute(user: $viewer)) {
                    throw new UserError(message: 'This step is not contribuable.');
                }
                $this->em->remove($vote);
                $proposal = $vote->getProposal();
                \assert(assertion: $proposal instanceof Proposal);
                $this->indexer->remove(entityFQN: ClassUtils::getClass(object: $vote), identifier: $vote->getId());
                $this->indexer->index(
                    entityFQN: ClassUtils::getClass(object: $proposal),
                    identifier: $proposal->getId()
                );

                $this->proposalVoteAccountHandler->checkIfUserVotesAreStillAccounted(
                    step: $step,
                    vote: $vote,
                    user: $viewer,
                    isAddingVote: false
                );
                unset($votes[$key]);
            }
        }
        $this->em->flush();
        if (!empty($votes->getArrayCopy())) {
            $this->reindexObjects(objects: $votes->getArrayCopy());
        }
        $this->indexer->finishBulk();

        $this->viewerProposalVotesDataLoader->invalidate(user: $viewer);

        return [
            'step' => $step,
            'votes' => $this->getConnection(votes: $votes->getArrayCopy(), args: $input),
            'viewer' => $viewer,
        ];
    }

    protected function getConnection(array $votes, Argument $args): ConnectionInterface
    {
        $connection = $this->connectionBuilder->connectionFromArray(array: array_values(array: $votes), args: $args);
        $connection->setTotalCount(totalCount: \count(value: $votes));

        return $connection;
    }

    /**
     * @param array<int, AbstractVote> $objects
     */
    private function reindexObjects(array $objects): void
    {
        /** @var AbstractVote $object */
        foreach ($objects as $object) {
            $this->indexer->index(entityFQN: ClassUtils::getClass(object: $object), identifier: $object->getId());

            $proposal = $object->getProposal();
            if (null !== $proposal) {
                $this->indexer->index(
                    entityFQN: ClassUtils::getClass(object: $proposal),
                    identifier: $proposal->getId()
                );
            }
        }
    }
}
