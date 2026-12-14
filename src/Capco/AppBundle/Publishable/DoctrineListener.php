<?php

namespace Capco\AppBundle\Publishable;

use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Interfaces\ContributionInterface;
use Capco\AppBundle\Entity\Interfaces\DraftableInterface;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Model\Publishable;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\EventSubscriber;
use Doctrine\Persistence\Event\LifecycleEventArgs;

class DoctrineListener implements EventSubscriber
{
    public function __construct(
        private readonly Manager $manager
    ) {}

    public function getSubscribedEvents(): array
    {
        return ['prePersist'];
    }

    public function prePersist(LifecycleEventArgs $args)
    {
        $entity = $args->getObject();

        if (!$entity instanceof Publishable) {
            return;
        }

        if ($entity instanceof Proposal) {
            $step = $entity->getStep();
            $requiresPriorModeration = $step instanceof CollectStep && $step->isProposalModerationEnabled();
            $entity->setRequiresPriorModeration(requiresPriorModeration: $requiresPriorModeration);
            if ($requiresPriorModeration) {
                $entity->unpublish();
            }
        }

        if ($entity->isPublished()) {
            return;
        }

        if ($entity instanceof Comment) {
            self::handleCommentPublished(comment: $entity);

            return;
        }

        self::setPublishedStatus(entity: $entity);
    }

    public static function setPublishedStatus(Publishable $entity)
    {
        /** @var User $author */
        $author = $entity->getAuthor();

        if (!self::handleContribution(entity: $entity)) {
            return;
        }

        if (!$author || $author->isEmailConfirmed()) {
            if ($entity instanceof DraftableInterface && $entity->isDraft()) {
                return;
            }
            if ($entity instanceof Proposal && $entity->requiresPriorModeration()) {
                return;
            }
            $entity->setPublishedAt(publishedAt: new \DateTime());
        }
    }

    public function handleCommentPublished(Comment $comment)
    {
        $isModerationEnabled = $this->manager->isActive(name: Manager::moderation_comment);
        $isAnonymousComment = !$comment->getAuthor() && $comment->getAuthorEmail();
        if ($isAnonymousComment && $isModerationEnabled) {
            return;
        }
        self::setPublishedStatus(entity: $comment);
    }

    private static function handleContribution(Publishable $entity): bool
    {
        if (!$entity instanceof ContributionInterface) {
            return true;
        }

        if (ContributionCompletionStatus::MISSING_REQUIREMENTS === $entity->getCompletionStatus()) {
            return false;
        }

        if (!$entity->getStep()) {
            return true;
        }

        $requirements = $entity->getStep()->getRequirements();
        $hasEmailRequirements = 1 === $requirements->filter(p: fn ($requirement) => Requirement::EMAIL_VERIFIED === $requirement->getType())->count();

        $participant = $entity->getParticipant();
        if ($hasEmailRequirements && $participant && !$participant->isEmailConfirmed()) {
            return false;
        }

        return true;
    }
}
