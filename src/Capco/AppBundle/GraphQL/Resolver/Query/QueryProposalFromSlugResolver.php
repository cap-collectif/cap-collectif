<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class QueryProposalFromSlugResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalRepository $repository,
        private readonly ParticipantHelper $participantHelper
    ) {}

    public function __invoke(Argument $args, $viewer): ?Proposal
    {
        $proposal = $this->repository->getOneBySlug(slug: $args->offsetGet(offset: 'slug'));

        if (!$proposal) {
            return null;
        }

        $participant = $viewer ? null : $this->getParticipant(args: $args);
        $participantCanSeeProposal = $participant && $proposal->getParticipant() === $participant;
        $emailToken = $args->offsetGet(offset: 'emailToken');
        $emailTokenCanSeeProposal = !$viewer
            && \is_string(value: $emailToken)
            && $proposal->canViewPendingModerationWithEmailToken(token: $emailToken);

        if (
            $proposal->isDraft()
            && $proposal->getAuthor() !== $viewer
            && !$participantCanSeeProposal
        ) {
            return null;
        }

        if (!$proposal->viewerCanSee(viewer: $viewer) && !$participantCanSeeProposal && !$emailTokenCanSeeProposal) {
            return null;
        }

        if ($proposal->isDeleted()) {
            return null;
        }

        return $proposal;
    }

    private function getParticipant(Argument $args): ?Participant
    {
        $participantToken = $args->offsetGet(offset: 'participantToken');
        if (!$participantToken) {
            return null;
        }

        try {
            return $this->participantHelper->getParticipantByToken(token: $participantToken);
        } catch (ParticipantNotFoundException) {
            return null;
        }
    }
}
