<?php

namespace Capco\AppBundle\GraphQL\Mutation\Proposal;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalStepPaperVoteCounter;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ProposalStepPaperVoteCounterRepository;
use Capco\AppBundle\Security\ProposalVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateProposalStepPaperVoteCounterMutation implements MutationInterface
{
    use MutationTrait;

    final public const PROPOSAL_NOT_FOUND = 'PROPOSAL_NOT_FOUND';
    final public const STEP_NOT_FOUND = 'STEP_NOT_FOUND';
    final public const STEP_NOT_VOTABLE = 'STEP_NOT_VOTABLE';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $resolver,
        private readonly ProposalStepPaperVoteCounterRepository $repository,
        private readonly Indexer $indexer,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $proposal = $this->getProposal(input: $input, viewer: $viewer);
            $step = $this->getStep(input: $input, viewer: $viewer);
            $paperVote = $this->getOrCreatePaperVote(proposal: $proposal, step: $step);
            $paperVote->setTotalCount(totalCount: $input->offsetGet(offset: 'totalCount'));
            $paperVote->setTotalPointsCount(totalPointsCount: $input->offsetGet(offset: 'totalPointsCount'));
            $this->em->flush();
            $this->indexer->index(entityFQN: $proposal::class, identifier: $proposal->getId());
            $this->indexer->finishBulk();
        } catch (UserError $error) {
            return ['error' => $error->getMessage()];
        }

        return ['proposal' => $proposal];
    }

    public function isGranted(string $proposalId, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }
        $proposal = $this->resolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $viewer);

        if ($proposal) {
            return $this->authorizationChecker->isGranted(ProposalVoter::EDIT, $proposal);
        }

        return false;
    }

    private function getOrCreatePaperVote(
        Proposal $proposal,
        AbstractStep $step
    ): ProposalStepPaperVoteCounter {
        $criteria = ['proposal' => $proposal];
        if ($step) {
            $criteria['step'] = $step;
        }

        $paperVote = $this->repository->findOneBy(criteria: $criteria);
        if (null === $paperVote) {
            $paperVote = self::createPaperVote(proposal: $proposal, step: $step);
            $this->em->persist($paperVote);
        }

        return $paperVote;
    }

    private function getStep(Argument $input, User $viewer): AbstractStep
    {
        $step = $this->resolver->resolve(uuidOrGlobalId: $input->offsetGet(offset: 'step'), userOrAnon: $viewer);
        if (!($step instanceof CollectStep) && !($step instanceof SelectionStep)) {
            throw new UserError(message: self::STEP_NOT_FOUND);
        }

        if (!$step->isVotable()) {
            throw new UserError(message: self::STEP_NOT_VOTABLE);
        }

        return $step;
    }

    private function getProposal(Argument $input, User $viewer): Proposal
    {
        $proposal = $this->resolver->resolve(uuidOrGlobalId: $input->offsetGet(offset: 'proposal'), userOrAnon: $viewer);

        if (null === $proposal) {
            throw new UserError(message: self::PROPOSAL_NOT_FOUND);
        }

        return $proposal;
    }

    private static function createPaperVote(
        Proposal $proposal,
        AbstractStep $step
    ): ProposalStepPaperVoteCounter {
        return (new ProposalStepPaperVoteCounter())
            ->setProposal(proposal: $proposal)
            ->setStep(step: $step)
            ->setTotalCount(totalCount: 0)
            ->setTotalPointsCount(totalPointsCount: 0)
        ;
    }
}
