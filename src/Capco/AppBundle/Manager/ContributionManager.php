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

        $this->publishPendingModerationContributionsById(proposalIds: $proposalIds);
        $this->indexer->finishBulk();

        return [] !== $proposalIds;
    }

    public function publishContributions(ContributorInterface $contributor): bool
    {
        $republishedCount = 0;
        foreach ($this->getContributions(contributor: $contributor) as $contribution) {
            if ($contribution instanceof Publishable) {
                if ($contribution instanceof Proposal && $contribution->requiresPriorModeration()) {
                    continue;
                }

                $step = $contribution->getStep();
                // We only publish comments (no step)
                // or contributions in an open step
                if (!$step || $step->isOpen()) {
                    $contribution->setPublishedAt(publishedAt: new \DateTime());
                }
                ++$republishedCount;
                if ($contribution instanceof IndexableInterface) {
                    $this->indexer->index(
                        entityFQN: ClassUtils::getClass(object: $contribution),
                        identifier: $contribution->getId()
                    );
                }
            }
        }

        try {
            $this->indexer->finishBulk();
        } catch (\RuntimeException) {
            // In some rare cases indexation could failed
            // the user will not see his published contributions
            // Until next indexation
            $this->logger->warning(message: 'Could not index, published contributions of a user.', context: [
                'userId' => method_exists(object_or_class: $contributor, method: 'getId') ? $contributor->getId() : null,
            ]);
        }

        return $republishedCount > 0;
    }

    /** @param list<string> $proposalIds */
    public function publishPendingModerationProposalIds(array $proposalIds): void
    {
        $this->publishPendingModerationContributionsById(proposalIds: $proposalIds);
        $this->indexer->finishBulk();
    }

    /** @param list<string> $proposalIds */
    private function publishPendingModerationContributionsById(array $proposalIds): void
    {
        foreach ($proposalIds as $proposalId) {
            $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
            if ($proposal instanceof Proposal && $proposal->isPendingPriorModerationDecision()) {
                $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal->getId());
                $this->publisher->publish(
                    messageType: CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
                    message: new Message(body: json_encode(value: ['proposalId' => $proposal->getId()], flags: \JSON_THROW_ON_ERROR))
                );
            }
        }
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
