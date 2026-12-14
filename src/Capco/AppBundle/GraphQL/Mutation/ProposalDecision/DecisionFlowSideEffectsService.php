<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProposalDecision;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalDecision;
use Capco\AppBundle\Enum\ProposalStatementState;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

final class DecisionFlowSideEffectsService
{
    public function __construct(
        private readonly Indexer $indexer,
        private readonly Publisher $publisher
    ) {}

    public function handlePostFlush(
        Proposal $proposal,
        string $oldState,
        ProposalDecision $proposalDecision
    ): void {
        $this->indexProposal(proposal: $proposal);
        $this->notifyIfDecision(oldState: $oldState, proposalDecision: $proposalDecision);
    }

    private function indexProposal(Proposal $proposal): void
    {
        $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal->getId());
        $this->indexer->finishBulk();
    }

    private function notifyIfDecision(string $oldState, ProposalDecision $proposalDecision): void
    {
        $message = [
            'type' => 'decision',
            'proposalId' => $proposalDecision->getProposal()->getId(),
            'date' => $proposalDecision->getUpdatedAt()->format(format: 'Y-m-d H:i:s'),
        ];

        if (
            ProposalStatementState::DONE === $proposalDecision->getState()
            && $proposalDecision->getState() != $oldState
        ) {
            $encodedMessage = json_encode(value: $message) ?: '';
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_ANALYSE,
                message: new Message(body: $encodedMessage)
            );
        }
    }
}
