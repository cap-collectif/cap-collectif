<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Repository\VocalContributionRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class QueryHomepageVocalContributionResolver implements QueryInterface
{
    public function __construct(
        private readonly VocalContributionRepository $repository,
        private readonly ParticipantHelper $participantHelper
    ) {}

    public function __invoke(string $id, ?string $participantToken, ?User $viewer): ?VocalContribution
    {
        $decoded = GlobalId::fromGlobalId(globalId: $id);
        if ('VocalContribution' !== ($decoded['type'] ?? null)) {
            return null;
        }

        $contribution = $this->repository->find(id: $decoded['id']);
        if (!$contribution || $viewer) {
            return $viewer && $contribution?->getUser() === $viewer ? $contribution : null;
        }

        if (!$participantToken || !$contribution->getParticipant()) {
            return null;
        }

        try {
            return $this->participantHelper->getParticipantByToken(token: $participantToken) === $contribution->getParticipant()
                ? $contribution
                : null;
        } catch (ParticipantNotFoundException) {
            return null;
        }
    }
}
