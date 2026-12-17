<?php

namespace Capco\AppBundle\Manager;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\IndexableInterface;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Model\Publishable;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class ContributionManager
{
    public function __construct(
        private readonly Indexer $indexer,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em,
        private readonly Publisher $publisher
    ) {}

    /**
     * Consumes the confirmation token exactly once and publishes moderation
     * events only after the transaction has committed.
     */
    public function confirmAndPublish(ContributorInterface $contributor, callable $confirm): bool
    {
        if (!method_exists(object_or_class: $contributor, method: 'getId') || null === $contributor->getId()) {
            $confirm($contributor);

            return false;
        }

        $result = $this->em->transactional(func: function () use ($contributor, $confirm): array {
            $lockedContributor = $this->em->find(
                ClassUtils::getClass(object: $contributor),
                $contributor->getId(),
                LockMode::PESSIMISTIC_WRITE
            );
            if (!$lockedContributor instanceof ContributorInterface || $lockedContributor->isEmailConfirmed()) {
                return ['proposalIds' => []];
            }

            $proposalIds = [];
            foreach ($this->getContributions(contributor: $lockedContributor) as $contribution) {
                if ($contribution instanceof Proposal && $contribution->requiresPriorModeration()) {
                    $proposalIds[] = $contribution->getId();
                }
            }

            $confirm($lockedContributor);
            $this->em->flush();

            return ['proposalIds' => $proposalIds];
        });
        $proposalIds = $result['proposalIds'];

        $this->publishPendingModerationProposalIds(proposalIds: $proposalIds);

        return [] !== $proposalIds;
    }

    public function publishContributions(ContributorInterface $contributor): bool
    {
        $hasContributions = false;
        foreach ($this->getContributions(contributor: $contributor) as $contribution) {
            if ($contribution instanceof Publishable && $this->publishContribution(contribution: $contribution)) {
                $hasContributions = true;
            }
        }

        try {
            $this->indexer->finishBulk();
        } catch (\RuntimeException) {
            $this->logger->warning(message: 'Could not index, published contributions of a user.', context: [
                'userId' => method_exists(object_or_class: $contributor, method: 'getId') ? $contributor->getId() : null,
            ]);
        }

        return $hasContributions;
    }

    public function publishContribution(Publishable $contribution): bool
    {
        if ($contribution instanceof Proposal && $contribution->requiresPriorModeration()) {
            return false;
        }

        // Closing a step stops new publication dates, but confirmation still affects the index.
        if (null === $contribution->getPublishedAt() && ($contribution->getStep()?->isOpen() ?? true)) {
            $contribution->setPublishedAt(publishedAt: new \DateTime());
        }
        if ($contribution instanceof IndexableInterface) {
            $this->indexer->index(
                entityFQN: ClassUtils::getClass(object: $contribution),
                identifier: $contribution->getId()
            );
        }

        return true;
    }

    /** @param list<string> $proposalIds */
    public function publishPendingModerationProposalIds(array $proposalIds): void
    {
        foreach ($proposalIds as $proposalId) {
            $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
            if ($proposal instanceof Proposal && $proposal->isPendingPriorModerationDecision()) {
                $this->indexer->index(entityFQN: Proposal::class, identifier: $proposalId);
                $this->sendModerationEvent(proposalId: $proposalId);
            }
        }
        $this->indexer->finishBulk();
    }

    public function publishPendingProposalAfterConfirmation(Proposal $proposal): void
    {
        if (!$proposal->isPendingPriorModerationDecision()) {
            return;
        }

        // A failed bulk operation must retry this proposal before notifying moderators.
        $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal->getId());
        $this->indexer->finishBulk();
        $this->sendModerationEvent(proposalId: $proposal->getId());
    }

    private function sendModerationEvent(string $proposalId): void
    {
        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
            message: new Message(body: json_encode(value: ['proposalId' => $proposalId], flags: \JSON_THROW_ON_ERROR))
        );
    }

    /** @return iterable<Publishable> */
    private function getContributions(ContributorInterface $contributor): iterable
    {
        if ($contributor instanceof User) {
            return $contributor->getContributions();
        }

        if ($contributor instanceof Participant) {
            return $contributor->getProposals();
        }

        return [];
    }
}
