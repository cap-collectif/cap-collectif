<?php

namespace Capco\AppBundle\Processor\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\Notifier\ProposalRevisionNotifier;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\ProposalRevisionRepository;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class ProposalRevisionProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly ProposalRevisionRepository $proposalRevisionRepository,
        private readonly ProposalRevisionNotifier $notifier,
        private readonly LoggerInterface $logger
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);

        $proposalRevision = $this->getProposalRevisionFromMessage(json: $json);
        if (!$proposalRevision) {
            return false;
        }

        $proposal = $this->getProposalFromMessage(json: $json);
        if (!$proposal) {
            return false;
        }

        $this->notifier->onCreate(revision: $proposalRevision, proposal: $proposal);

        return true;
    }

    private function getProposalRevisionFromMessage(array $json): ?ProposalRevision
    {
        $proposalRevision = $this->proposalRevisionRepository->find(id: $json['proposalRevisionId']);

        if (empty($proposalRevision)) {
            $this->logger->error(
                message: self::class
                    . ' - Unable to find revision with for proposal revision id: '
                    . $json['proposalRevisionId']
            );
        }

        return $proposalRevision;
    }

    private function getProposalFromMessage(array $json): ?Proposal
    {
        $proposal = $this->proposalRepository->find(id: $json['proposalId']);

        if (empty($proposal)) {
            $this->logger->error(
                message: self::class . ' - Unable to find proposal with for id: ' . $json['proposalId']
            );
        }

        return $proposal;
    }
}
