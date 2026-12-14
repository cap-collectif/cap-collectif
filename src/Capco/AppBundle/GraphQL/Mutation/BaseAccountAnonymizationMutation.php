<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Anonymizer\UserAnonymizer;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\HighlightedEvent;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\EventListener\SoftDeleteEventListener;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalAuthorDataLoader;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\AbstractResponseRepository;
use Capco\AppBundle\Repository\CommentRepository;
use Capco\AppBundle\Repository\EventRepository;
use Capco\AppBundle\Repository\HighlightedContentRepository;
use Capco\AppBundle\Repository\MailingListRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\MediaResponseRepository;
use Capco\AppBundle\Repository\NewsletterSubscriptionRepository;
use Capco\AppBundle\Repository\ProposalEvaluationRepository;
use Capco\AppBundle\Repository\ReportingRepository;
use Capco\AppBundle\Repository\UserGroupRepository;
use Capco\AppBundle\Repository\ValueResponseRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class BaseAccountAnonymizationMutation extends BaseDeleteMutation
{
    protected array $originalEventListeners = [];

    public function __construct(
        EntityManagerInterface $em,
        MediaProvider $mediaProvider,
        protected TranslatorInterface $translator,
        protected RedisStorageHelper $redisStorageHelper,
        protected UserGroupRepository $groupRepository,
        protected ProposalAuthorDataLoader $proposalAuthorDataLoader,
        protected CommentRepository $commentRepository,
        protected ProposalEvaluationRepository $proposalEvaluationRepository,
        protected AbstractResponseRepository $abstractResponseRepository,
        protected NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        protected MediaRepository $mediaRepository,
        protected MediaResponseRepository $mediaResponseRepository,
        protected ValueResponseRepository $valueResponseRepository,
        protected ReportingRepository $reportingRepository,
        protected EventRepository $eventRepository,
        protected HighlightedContentRepository $highlightedContentRepository,
        protected MailingListRepository $mailingListRepository,
        protected LoggerInterface $logger,
        protected UserAnonymizer $userAnonymizer,
        private readonly SendInBluePublisher $sendInBluePublisher
    ) {
        parent::__construct(em: $em, mediaProvider: $mediaProvider);
    }

    public function eraseRemainingAssociatedContent(User $user): void
    {
        $contributions = $user->getContributions();
        $reports = $this->reportingRepository->findBy(criteria: ['Reporter' => $user]);
        $events = $this->eventRepository->findBy(criteria: ['author' => $user]);
        $highlightedContents = $this->highlightedContentRepository->findAll();

        foreach ($contributions as $contribution) {
            if (method_exists(object_or_class: $contribution, method: 'setTitle')) {
                $contribution->setTitle($this->translator->trans(id: 'deleted-title'));
            }
            if (method_exists(object_or_class: $contribution, method: 'setBody')) {
                $contribution->setBody($this->translator->trans(id: 'deleted-content-by-author'));
            }
            if (method_exists(object_or_class: $contribution, method: 'setSummary')) {
                $contribution->setSummary(null);
            }
            if (method_exists(object_or_class: $contribution, method: 'getMedia') && $contribution->getMedia()) {
                try {
                    $this->removeObjectMedia(object: $contribution);
                } catch (\Exception $e) {
                    $this->logger->error(message: __METHOD__ . ' : ' . $e->getMessage());
                }
            }
            if ($contribution instanceof Proposal) {
                $this->deleteResponsesContent(proposal: $contribution, deletedBodyText: $this->translator->trans(id: 'deleted-content-by-author'));
                $contribution->setAddress(address: null);
                $contribution->setEstimation(estimation: null);
                $contribution->setCategory(category: null);
                $contribution->setTheme(theme: null);
                $contribution->setDistrict(district: null);
            }
        }

        foreach ($reports as $report) {
            $report->setBody($this->translator->trans(id: 'deleted-content-by-author'));
        }

        foreach ($events as $event) {
            foreach ($highlightedContents as $content) {
                if (
                    $content instanceof HighlightedEvent
                    && $content->getEvent()->getId() === $event->getId()
                ) {
                    $this->em->remove($content);
                }
            }
            $this->em->remove($event);
        }

        $this->em->flush();
        $this->redisStorageHelper->recomputeUserCounters(user: $user);
    }

    public function deleteRemovableContributions(User $user): void
    {
        // Disable the built-in softdelete
        $filters = $this->em->getFilters();
        if ($filters->isEnabled(name: 'softdeleted')) {
            $filters->disable(name: 'softdeleted');
        }
        $this->disableListeners();

        $contributions = $user->getContributions();
        $toDeleteList = [];
        foreach ($contributions as $contribution) {
            if ($this->shouldContributionBeDeleted(user: $user, contribution: $contribution)) {
                $toDeleteList[] = $contribution;
                $this->deleteResponsesAndEvaluationsFromProposal(user: $user, proposal: $contribution);
            } elseif ($this->shouldContributionBeHidden(contribution: $contribution)) {
                $contribution->setBody($this->translator->trans(id: 'deleted-content-by-author'));
            }

            if (method_exists(object_or_class: $contribution, method: 'getMedia') && $contribution->getMedia()) {
                try {
                    $this->removeObjectMedia(object: $contribution);
                } catch (\Exception $e) {
                    $this->logger->error(message: __METHOD__ . ' : ' . $e->getMessage());
                }
            }
        }

        foreach ($toDeleteList as $toDelete) {
            $this->em->remove($toDelete);
        }

        $this->em->flush();
        $this->enableListeners();
        $this->redisStorageHelper->recomputeUserCounters(user: $user);
    }

    protected function anonymizeAccount(User $user): void
    {
        $email = $user->getEmail();
        $this->userAnonymizer->anonymize(user: $user);
        $this->sendInBluePublisher->pushToSendinblue(method: 'deleteUserFromSendInBlue', args: ['email' => $email]);
    }

    private function deleteResponsesAndEvaluationsFromProposal(User $user, $proposal): void
    {
        if (
            ($proposal instanceof Proposal
                || $proposal instanceof Opinion
                || $proposal instanceof Source
                || $proposal instanceof Argument)
            && $proposal->getStep()
            && $proposal->getStep()->canContribute($user)
        ) {
            foreach (
                $this->proposalEvaluationRepository->findBy(criteria: ['proposal' => $proposal->getId()]) as $evaluation
            ) {
                $this->em->remove($evaluation);
            }

            foreach (
                $this->abstractResponseRepository->findBy(criteria: ['proposal' => $proposal->getId()]) as $response
            ) {
                $this->em->remove($response);
            }
        }
    }

    private function shouldContributionBeDeleted(User $user, $contribution): bool
    {
        if (
            null !== $contribution->getRelated()
            && $contribution instanceof AbstractVote
            && method_exists(object_or_class: $contribution->getRelated(), method: 'getStep')
            && $contribution->getRelated()->getStep()
            && $contribution->getRelated()->getStep()->canContribute($user)
        ) {
            return true;
        }
        if ($contribution instanceof Comment) {
            if (!$this->commentRepository->findOneBy(criteria: ['parent' => $contribution->getId()])) {
                return true;
            }
        } elseif (
            ($contribution instanceof Proposal
                || $contribution instanceof Opinion
                || $contribution instanceof Source
                || $contribution instanceof Argument)
            && $contribution->getStep()
            && $contribution->getStep()->canContribute($user)
        ) {
            return true;
        }

        return false;
    }

    private function shouldContributionBeHidden($contribution): bool
    {
        return $contribution instanceof Comment
            && $this->commentRepository->findOneBy(criteria: ['parent' => $contribution->getId()]);
    }

    private function enableListeners(): void
    {
        foreach ($this->originalEventListeners as $eventName => $listener) {
            $this->em->getEventManager()->addEventListener(events: $eventName, listener: $listener);
        }
    }

    private function removeObjectMedia($object): void
    {
        $this->userAnonymizer->removeObjectMedia(object: $object);
    }

    private function deleteResponsesContent(Proposal $proposal, string $deletedBodyText): void
    {
        $valueResponses = $this->valueResponseRepository->findBy(criteria: ['proposal' => $proposal]);
        $mediaResponses = $this->mediaResponseRepository->findBy(criteria: ['proposal' => $proposal]);

        /** @var Reply $reply */
        foreach ($valueResponses as $reply) {
            $reply->setValue($deletedBodyText);
        }
        foreach ($mediaResponses as $response) {
            $response->getMedias()->clear();
        }
        foreach ($mediaResponses as $response) {
            $medias = $response->getMedias();
            foreach ($medias as $media) {
                $this->removeMedia(media: $media);
            }
        }
    }

    private function disableListeners(): void
    {
        foreach ($this->em->getEventManager()->getListeners() as $eventName => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof SoftDeleteEventListener) {
                    // store the event listener, that gets removed
                    $this->originalEventListeners[$eventName] = $listener;

                    // remove the SoftDeletableSubscriber event listener
                    $this->em->getEventManager()->removeEventListener(events: $eventName, listener: $listener);
                }
            }
        }
    }
}
