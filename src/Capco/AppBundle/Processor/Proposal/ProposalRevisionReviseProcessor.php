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
use Symfony\Component\HttpKernel\KernelInterface;

class ProposalRevisionReviseProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly ProposalRevisionRepository $proposalRevisionRepository,
        private readonly ProposalRevisionNotifier $notifier,
        private readonly KernelInterface $kernel,
        private readonly LoggerInterface $logger
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);

        $proposalRevisions = $this->getProposalRevisionsFromMessage(json: $json);
        if (!$proposalRevisions) {
            return false;
        }

        $proposal = $this->getProposalFromMessage(json: $json);
        if (!$proposal) {
            return false;
        }

        $this->notifier->onUpdate(revisions: $proposalRevisions, proposal: $proposal, revisedAt: $json['date']);

        return true;
    }

    /**
     * @return array<ProposalRevision>
     */
    private function getProposalRevisionsFromMessage(array $json): ?array
    {
        $revisedAt
            = 'test' == $this->kernel->getEnvironment()
                ? (new \DateTime(datetime: $json['date']))->setTime(hour: 00, minute: 00)
                : new \DateTime(datetime: $json['date']);

        $proposalRevisions = $this->proposalRevisionRepository->findBy(criteria: [
            'revisedAt' => $revisedAt,
            'proposal' => $json['proposalId'],
        ]);

        if (empty($proposalRevisions)) {
            $this->logger->error(
                message: self::class
                    . ' - Unable to find revisions with for proposal id: '
                    . $json['proposalId']
            );
        }

        return $proposalRevisions;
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
