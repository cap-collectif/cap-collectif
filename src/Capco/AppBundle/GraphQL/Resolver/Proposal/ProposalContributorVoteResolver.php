<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\ProposalStepInterface;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ProposalContributorVoteResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository
    ) {}

    public function __invoke(Proposal $proposal, Arg $args, ?User $viewer = null): ?AbstractVote
    {
        $base64Token = $args->offsetGet(offset: 'token');
        $stepId = $args->offsetGet(offset: 'step');

        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer);
        $token = base64_decode(string: (string) $base64Token);

        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        if (!$step instanceof ProposalStepInterface) {
            return null;
        }

        if ($step instanceof SelectionStep) {
            return $this->proposalSelectionVoteRepository->findOneByProposalTokenAndStep(proposal: $proposal, token: $token, step: $step);
        }

        return $this->proposalCollectVoteRepository->findOneByProposalTokenAndStep(proposal: $proposal, token: $token, step: $step);
    }
}
