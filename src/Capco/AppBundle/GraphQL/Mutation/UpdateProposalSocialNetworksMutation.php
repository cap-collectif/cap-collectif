<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\Error\BaseProposalError;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;

class UpdateProposalSocialNetworksMutation implements MutationInterface
{
    use MutationTrait;

    final public const PROPOSAL_DOESNT_ALLOW_SOCIAL_NETWORKS = 'PROPOSAL_DOESNT_ALLOW_SOCIAL_NETWORKS';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $proposal = $this->getProposal(input: $input, viewer: $viewer);
            $this->updateProposalSocialNetworks(input: $input, proposal: $proposal);

            return ['proposal' => $proposal, 'errorCode' => null];
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }
    }

    private function getProposal(Arg $input, User $viewer): Proposal
    {
        $proposalId = $input->offsetGet(offset: 'proposalId');
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $viewer);
        if (!$proposal || !$proposal instanceof Proposal) {
            $this->logger->error(message: 'Unknown proposal with id: ' . $proposalId);

            throw new UserError(message: BaseProposalError::PROPOSAL_NOT_FOUND);
        }
        if (!$proposal->getProposalForm()->isUsingAnySocialNetworks()) {
            $this->logger->error(
                message: 'Proposal form does not allow social networks on proposal with id: ' . $proposalId
            );

            throw new UserError(message: self::PROPOSAL_DOESNT_ALLOW_SOCIAL_NETWORKS);
        }

        if (!$proposal->isUserAuthor(user: $viewer) && !$viewer->isAdmin()) {
            throw new UserError(message: BaseProposalError::ACCESS_DENIED);
        }

        return $proposal;
    }

    private function updateProposalSocialNetworks(Arg $input, Proposal $proposal): void
    {
        $values = $input->getArrayCopy();

        ProposalMutation::hydrateSocialNetworks(values: $values, proposal: $proposal, proposalForm: $proposal->getProposalForm());
        $this->em->flush();
    }
}
