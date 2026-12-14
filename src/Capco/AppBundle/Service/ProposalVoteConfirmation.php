<?php

declare(strict_types=1);

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\AbstractProposalVote;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Message\ProposalVoteConfirmationMessage;
use Capco\UserBundle\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\TransportException;
use Symfony\Component\Messenger\MessageBusInterface;

class ProposalVoteConfirmation
{
    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger,
    ) {}

    public function schedule(AbstractProposalVote $vote): void
    {
        $step = $vote->getStep();
        if (
            !($step instanceof CollectStep || $step instanceof SelectionStep)
            || !$step->getSendVoteConfirmationEmail()
            || !$step->isVotable()
            || null !== $step->getVotesMin()
            || $step->isNumberOfVotesLimitted()
            || !self::getRecipient(vote: $vote)
        ) {
            return;
        }

        try {
            $this->bus->dispatch(new ProposalVoteConfirmationMessage(voteId: (int) $vote->getId()));
        } catch (TransportException $exception) {
            $this->logger->error(message: 'Unable to queue the proposal vote confirmation email.', context: [
                'voteId' => $vote->getId(),
                'exception' => $exception,
            ]);
        }
    }

    public static function getRecipient(AbstractProposalVote $vote): Participant|User|null
    {
        if (ContributionCompletionStatus::COMPLETED !== $vote->getCompletionStatus() || !$vote->getIsAccounted() || $vote->getMediator()) {
            return null;
        }

        $voter = $vote->getUser() ?? $vote->getParticipant();

        return $voter && $voter->getEmail() && $voter->isEmailConfirmed() && !$voter->isAnonymized() ? $voter : null;
    }
}
