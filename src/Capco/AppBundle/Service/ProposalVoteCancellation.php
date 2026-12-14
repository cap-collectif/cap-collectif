<?php

declare(strict_types=1);

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Mutation\RemoveProposalSmsVoteMutation;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Elastica\Exception\ExceptionInterface as ElasticsearchException;
use Psr\Log\LoggerInterface;

class ProposalVoteCancellation
{
    public const CANCELLED = 'cancelled';
    public const AUTHENTICATED = 'authenticated';
    public const CLOSED = 'closed';
    public const EXPIRED = 'expired';
    public const ALREADY_CANCELLED = 'already-cancelled';
    public const TRASHED = 'trashed';
    public const INVALID = 'invalid';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Indexer $indexer,
        private readonly ProposalVoteCancellationToken $tokens,
        private readonly RemoveProposalSmsVoteMutation $removeParticipantVote,
        private readonly LoggerInterface $logger,
    ) {}

    /** @return array{string, null|Participant|User} */
    public function cancel(\stdClass $payload, CollectStep|SelectionStep $step, ?Proposal $proposal): array
    {
        if ($payload->account) {
            return $this->authenticateAccount(payload: $payload);
        }
        if (!$step->isOpen()) {
            return [self::CLOSED, null];
        }
        if ($proposal?->isTrashed()) {
            return [self::TRASHED, null];
        }

        [$status, $voter] = $this->em->getConnection()->transactional(func: function () use ($payload, $step, $proposal): array {
            // Lock the vote from the email so concurrent requests cannot cancel it twice.
            $vote = $this->em->find(AbstractVote::class, $payload->voteId, LockMode::PESSIMISTIC_WRITE);
            if (!$vote) {
                return [self::ALREADY_CANCELLED, null];
            }
            if (
                !($vote instanceof ProposalCollectVote || $vote instanceof ProposalSelectionVote)
                || !$proposal
                || $vote->getProposal() !== $proposal
                || $vote->getStep() !== $step
            ) {
                return [self::INVALID, null];
            }

            $voter = ProposalVoteConfirmation::getRecipient(vote: $vote);
            if (!$voter instanceof Participant || !$this->tokens->matchesRecipient(payload: $payload, voter: $voter) || !$step->canContribute()) {
                return [self::INVALID, null];
            }
            $this->removeParticipantVote->removeVote(currentVote: $vote, step: $step, participant: $voter, updateSearchIndex: false);

            return [self::CANCELLED, $voter];
        });

        if ($voter && $proposal) {
            $voteClass = $step instanceof CollectStep ? ProposalCollectVote::class : ProposalSelectionVote::class;

            try {
                $this->indexer->remove(entityFQN: $voteClass, identifier: $payload->voteId);
                $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
                $this->indexer->finishBulk();
            } catch (ElasticsearchException|\RuntimeException $exception) {
                // The Doctrine listener already scheduled the asynchronous index update.
                $this->logger->warning(message: 'Unable to refresh the search index after cancelling a proposal vote.', context: [
                    'voteId' => $payload->voteId,
                    'exception' => $exception,
                ]);
            }
        }

        return [$status, $voter];
    }

    /** @return array{string, ?User} */
    private function authenticateAccount(\stdClass $payload): array
    {
        if (time() >= $payload->issuedAt + ProposalVoteCancellationToken::ACCOUNT_LIFETIME) {
            return [self::EXPIRED, null];
        }

        if (isset($payload->userId)) {
            $voter = $this->em->find(className: User::class, id: $payload->userId);
        } else {
            // Previously issued account links identified their recipient through the vote.
            $vote = $this->em->find(className: AbstractVote::class, id: $payload->voteId);
            $voter = $vote instanceof ProposalCollectVote || $vote instanceof ProposalSelectionVote
                ? ProposalVoteConfirmation::getRecipient(vote: $vote)
                : null;
        }
        if (!$voter instanceof User || !$voter->isEnabled() || !$this->tokens->matchesRecipient(payload: $payload, voter: $voter)) {
            return [self::INVALID, null];
        }

        return [self::AUTHENTICATED, $voter];
    }
}
