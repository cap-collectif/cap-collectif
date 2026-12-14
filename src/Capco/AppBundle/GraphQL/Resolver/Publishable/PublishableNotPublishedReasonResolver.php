<?php

namespace Capco\AppBundle\GraphQL\Resolver\Publishable;

use Capco\AppBundle\Entity\Interfaces\DraftableInterface;
use Capco\AppBundle\Entity\NotPublishedReason;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Model\Publishable;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class PublishableNotPublishedReasonResolver implements QueryInterface
{
    public function __invoke(Publishable $publishable): ?string
    {
        if (
            $publishable->isPublished()
            || ($publishable instanceof DraftableInterface && $publishable->isDraft())
        ) {
            return null;
        }

        /** @var User $author */
        $author = $publishable->getAuthor();
        if (!$author) {
            return null;
        }
        if (
            $publishable instanceof Proposal
            && $publishable->requiresPriorModeration()
            && $author->isEmailConfirmed()
        ) {
            return NotPublishedReason::WAITING_MODERATION;
        }
        if ($author->isEmailConfirmed()) {
            return NotPublishedReason::ACCOUNT_CONFIRMED_TOO_LATE;
        }
        $step = $publishable->getStep();
        if (!$step || $step->isOpen()) {
            return NotPublishedReason::WAITING_AUTHOR_CONFIRMATION;
        }

        return NotPublishedReason::AUTHOR_NOT_CONFIRMED;
    }
}
