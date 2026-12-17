<?php

declare(strict_types=1);

namespace Capco\AppBundle\Manager;

use Capco\AppBundle\Elasticsearch\IndexableInterface;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\ContributionInterface;
use Capco\AppBundle\Entity\Interfaces\DraftableInterface;
use Capco\AppBundle\Entity\Interfaces\SoftDeleteable;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Message\PublishAccountContributions;
use Capco\AppBundle\Model\Publishable;
use Capco\UserBundle\DTO\AccountConfirmationResult;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(fromTransport: 'async', handles: PublishAccountContributions::class, method: 'publish')]
final class AccountContributionPublisher
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly ContributionManager $contributions,
        private readonly EntityManagerInterface $em,
        private readonly Indexer $indexer,
    ) {}

    public function snapshot(User $user): AccountConfirmationResult
    {
        $messages = [];
        $keys = [];
        foreach ($this->eligibleContributions(user: $user) as $key => $contribution) {
            if ($contribution instanceof Proposal && $contribution->requiresPriorModeration()) {
                $messages[] = new PublishAccountContributions(userId: $user->getId(), proposalId: $contribution->getId());
            } else {
                $keys[$key] = true;
            }
        }
        if ([] !== $keys) {
            $messages[] = new PublishAccountContributions(userId: $user->getId(), contributionKeys: $keys);
        }

        return new AccountConfirmationResult(publications: $messages);
    }

    public function publish(PublishAccountContributions $message): void
    {
        $user = $this->users->find(id: $message->userId);
        if (!$user || !$user->isEmailConfirmed() || $user->isAnonymized()) {
            return;
        }

        try {
            if (null !== $message->proposalId) {
                $this->publishPendingProposal(user: $user, proposalId: $message->proposalId);

                return;
            }

            $this->publishContributions(user: $user, keys: $message->contributionKeys);
        } catch (\Throwable $error) {
            $this->indexer->discardBulk();

            throw $error;
        }
    }

    private function publishPendingProposal(User $user, string $proposalId): void
    {
        $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
        if (!$proposal instanceof Proposal || $proposal->getAuthor() !== $user) {
            return;
        }
        if (!$this->isEligibleForConfirmation(contribution: $proposal)) {
            return;
        }

        $this->contributions->publishPendingProposalAfterConfirmation(proposal: $proposal);
    }

    /** @param array<string, true> $keys */
    private function publishContributions(User $user, array $keys): void
    {
        foreach ($this->eligibleContributions(user: $user) as $key => $contribution) {
            if (isset($keys[$key])) {
                $this->contributions->publishContribution(contribution: $contribution);
            }
        }
        $this->indexer->finishBulk();
        $this->em->flush();
    }

    /** @return iterable<string, IndexableInterface&Publishable> */
    private function eligibleContributions(User $user): iterable
    {
        foreach ($user->getContributions() as $contribution) {
            if (!$contribution instanceof Publishable || !$contribution instanceof IndexableInterface) {
                continue;
            }
            if ($this->isEligibleForConfirmation(contribution: $contribution)) {
                $key = ClassUtils::getClass(object: $contribution) . ':' . $contribution->getId();

                yield $key => $contribution;
            }
        }
    }

    private function isEligibleForConfirmation(Publishable $contribution): bool
    {
        return match (true) {
            $contribution instanceof DraftableInterface && $contribution->isDraft(),
            $contribution instanceof SoftDeleteable && $contribution->isDeleted(),
            $contribution instanceof Trashable && $contribution->isTrashed(),
            $contribution instanceof ContributionInterface && ContributionCompletionStatus::MISSING_REQUIREMENTS === $contribution->getCompletionStatus() => false,
            default => true,
        };
    }
}
