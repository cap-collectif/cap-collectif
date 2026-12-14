<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\DBAL\Enum\EventReviewStatusType;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventReview;
use Capco\AppBundle\Entity\Page;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\Model\TranslationInterface;
use Doctrine\ORM\EntityManagerInterface;

class MediaPublicationPolicy
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function fieldVisibility(object $entity, string $field): ?bool
    {
        $visibility = $this->isPublic(entity: $entity);
        if (false === $visibility) {
            return false;
        }
        if ($entity instanceof Proposal) {
            if ('body' === $field && !$entity->getProposalForm()->getUsingDescription()) {
                return false;
            }

            return \in_array(needle: $field, haystack: ['body', 'media'], strict: true) ? $visibility : null;
        }
        if ($entity instanceof Project) {
            return 'cover' === $field ? $visibility : null;
        }
        if ($entity instanceof AbstractResponse) {
            if ('value' === $field && AbstractQuestion::QUESTION_TYPE_EDITOR !== $entity->getQuestion()->getType()) {
                return null;
            }

            return \in_array(needle: $field, haystack: ['value', 'medias'], strict: true) ? $visibility : null;
        }
        if ($entity instanceof AbstractStep) {
            return \in_array(needle: $field, haystack: ['body', 'footer', 'debateContent', 'votesHelpText'], strict: true) ? $visibility : null;
        }
        if ($entity instanceof TranslationInterface) {
            return \in_array(needle: $field, haystack: ['body'], strict: true) ? $visibility : null;
        }

        return \in_array(needle: $field, haystack: ['body', 'media', 'cover'], strict: true) ? $visibility : null;
    }

    /**
     * @param array<string, array{mixed, mixed}> $changes
     *
     * @return iterable<array{object, ?list<string>}>
     */
    public function publicationChecks(object $entity, array $changes, bool $isNew): iterable
    {
        if ($isNew || $this->publicationChanged(entity: $entity, changes: $changes)) {
            yield [$entity, null];
            foreach ($this->descendants(parent: $entity) as $descendant) {
                yield [$descendant, null];
            }
        } elseif ($entity instanceof ProposalForm && true === ($changes['usingDescription'][1] ?? null)) {
            foreach ($entity->getProposals() as $proposal) {
                yield [$proposal, ['body']];
            }
        }
    }

    /** Null means the historical command must not guess the visibility. */
    public function isPublic(object $entity): ?bool
    {
        if ($entity instanceof VocalContribution) {
            return false;
        }
        if ($entity instanceof TranslationInterface) {
            return $this->isPublic(entity: $entity->getTranslatable());
        }
        if ($entity instanceof AbstractResponse) {
            if ($entity->getReply() || $entity->getAnalysis() || $entity->getProposalEvaluation()
                || $entity->getQuestion()->isPrivate() || $entity->getQuestion()->getHidden()) {
                return false;
            }

            return $entity->getProposal() ? $this->isPublic(entity: $entity->getProposal()) : false;
        }
        if ($entity instanceof Proposal) {
            return $entity->isPublished() && !$entity->isDraft() && !$entity->isTrashed() && !$entity->isDeleted()
                && $entity->isVisible() && $entity->getStep() && $entity->getStep()->getIsEnabled()
                && $entity->getProject()?->isPublic();
        }
        if ($entity instanceof Project) {
            return $entity->isPublic();
        }
        if ($entity instanceof AbstractStep) {
            return $entity->getIsEnabled() && $entity->getProject()?->isPublic();
        }
        if ($entity instanceof Page || $entity instanceof Theme) {
            return $entity->getIsEnabled();
        }
        if ($entity instanceof Post) {
            return $entity->isPublic();
        }
        if ($entity instanceof Event) {
            return $entity->isEnabledOrApproved();
        }

        return null;
    }

    /** @param array<string, array{mixed, mixed}> $changes */
    private function publicationChanged(object $entity, array $changes): bool
    {
        $fields = match (true) {
            $entity instanceof Project => $entity->isPublic() ? ['visibility'] : [],
            $entity instanceof Proposal => ['published', 'draft', 'trashedStatus', 'deletedAt', 'proposalForm'],
            $entity instanceof ProposalForm => ['step'],
            $entity instanceof ProjectAbstractStep => ['project', 'step'],
            $entity instanceof CollectStep => $entity->isPrivate() ? ['isEnabled'] : ['isEnabled', 'private'],
            $entity instanceof AbstractStep, $entity instanceof Page, $entity instanceof Theme => ['isEnabled'],
            $entity instanceof Selection => ['proposal', 'selectionStep'],
            $entity instanceof AbstractQuestion => ['private', 'hidden'],
            $entity instanceof AbstractResponse => ['proposal', 'question', 'reply', 'analysis', 'proposalEvaluation'],
            $entity instanceof Event => $entity->getReview() ? ['review'] : ['enabled', 'review'],
            $entity instanceof EventReview => EventReviewStatusType::APPROVED === $entity->getStatus() ? ['status'] : [],
            $entity instanceof Post => $entity->getIsPublished() ? ['isPublished', 'publishedAt'] : [],
            $entity instanceof TranslationInterface => ['translatable'],
            // Preserve conservative publication checks for content with unknown visibility.
            default => [
                'visibility', 'private', 'hidden', 'isEnabled', 'enabled', 'draft',
                'publishedAt', 'isPublished', 'trashedAt', 'deletedAt', 'status',
                'proposalForm', 'usingDescription', 'step', 'project', 'review',
                'proposal', 'question', 'reply', 'analysis', 'proposalEvaluation',
            ],
        };

        foreach (array_intersect_key($changes, array_fill_keys(keys: $fields, value: true)) as [$before, $after]) {
            if ($before instanceof \DateTimeInterface && $after instanceof \DateTimeInterface && $before == $after) {
                continue;
            }

            return true;
        }

        return false;
    }

    /** @return iterable<object> */
    private function descendants(object $parent): iterable
    {
        if ($parent instanceof EventReview) {
            foreach ($this->em->getRepository(Event::class)->findBy(criteria: ['review' => $parent]) as $event) {
                yield $event;

                yield from $this->descendants(parent: $event);
            }
        }
        if (method_exists(object_or_class: $parent, method: 'getTranslations')) {
            yield from $parent->getTranslations();
        }
        if ($parent instanceof ProjectAbstractStep && $parent->getStep()) {
            yield $parent->getStep();

            yield from $this->descendants(parent: $parent->getStep());
        }
        if ($parent instanceof Project) {
            foreach ($parent->getSteps() as $link) {
                yield $link->getStep();

                yield from $this->descendants(parent: $link->getStep());
            }
        } elseif ($parent instanceof CollectStep && $parent->getProposalForm()) {
            yield from $this->descendants(parent: $parent->getProposalForm());
        } elseif ($parent instanceof ProposalForm) {
            foreach ($parent->getProposals() as $proposal) {
                yield $proposal;

                yield from $proposal->getResponses();
            }
        } elseif ($parent instanceof AbstractQuestion) {
            yield from $parent->getResponses();
        } elseif ($parent instanceof Proposal) {
            yield from $parent->getResponses();
        } elseif ($parent instanceof Selection && $parent->getProposal()?->isPrivate()) {
            yield $parent->getProposal();

            yield from $parent->getProposal()->getResponses();
        }
    }
}
