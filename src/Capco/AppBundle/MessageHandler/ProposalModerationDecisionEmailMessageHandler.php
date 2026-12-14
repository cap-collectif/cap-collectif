<?php

namespace Capco\AppBundle\MessageHandler;

use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\AppBundle\Message\ProposalModerationDecisionEmailMessage;
use Capco\AppBundle\Notifier\ContributionNotifier;
use Capco\AppBundle\Notifier\ProposalNotifier;
use Capco\AppBundle\Repository\ProposalRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(fromTransport: 'async', handles: ProposalModerationDecisionEmailMessage::class)]
final class ProposalModerationDecisionEmailMessageHandler
{
    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly ContributionNotifier $contributionNotifier,
        private readonly ProposalNotifier $proposalNotifier,
    ) {}

    public function __invoke(ProposalModerationDecisionEmailMessage $message): void
    {
        $proposal = $this->proposalRepository->find(id: $message->proposalId);
        if (!$proposal) {
            throw new \RuntimeException(message: 'Unable to find proposal with id: ' . $message->proposalId);
        }

        if (ProposalPublicationStatus::PUBLISHED === $message->publicationStatus) {
            $this->proposalNotifier->onModerationPublication(proposal: $proposal);

            return;
        }

        if (\in_array(needle: $message->publicationStatus, haystack: [ProposalPublicationStatus::TRASHED, ProposalPublicationStatus::TRASHED_NOT_VISIBLE], strict: true)) {
            $this->contributionNotifier->onModeration(contribution: $proposal, includeTrashUrl: false, reason: $message->reason ?? '');

            return;
        }

        throw new \LogicException(message: 'Invalid moderation decision: ' . $message->publicationStatus);
    }
}
