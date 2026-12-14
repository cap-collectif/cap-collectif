<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ProposalPublicationStatusResolver implements QueryInterface
{
    public function __invoke(Proposal $proposal): string
    {
        if ($proposal->isArchived()) {
            return ProposalPublicationStatus::ARCHIVED;
        }

        if ($proposal->isDeleted()) {
            return ProposalPublicationStatus::DELETED;
        }

        if ($proposal->isDraft()) {
            return ProposalPublicationStatus::DRAFT;
        }

        if ($proposal->isTrashed()) {
            if (Trashable::STATUS_VISIBLE === $proposal->getTrashedStatus()) {
                return ProposalPublicationStatus::TRASHED;
            }

            return ProposalPublicationStatus::TRASHED_NOT_VISIBLE;
        }

        if (!$proposal->isPublished()) {
            if ($proposal->isAwaitingEmailConfirmationForPriorModeration()) {
                return ProposalPublicationStatus::UNPUBLISHED;
            }

            if ($proposal->requiresPriorModeration()) {
                return ProposalPublicationStatus::MODERATED;
            }

            return ProposalPublicationStatus::UNPUBLISHED;
        }

        return ProposalPublicationStatus::PUBLISHED;
    }
}
