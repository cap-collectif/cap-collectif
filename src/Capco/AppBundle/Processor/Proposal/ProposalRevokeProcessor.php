<?php

namespace Capco\AppBundle\Processor\Proposal;

use Capco\AppBundle\Notifier\AnalysisNotifier;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class ProposalRevokeProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly UserRepository $userRepository,
        private readonly AnalysisNotifier $notifier,
        private readonly LoggerInterface $logger
    ) {}

    public function process(Message $message, array $options): bool
    {
        $decoded = json_decode(json: (string) $message->getBody(), associative: true);
        $assigned = $this->userRepository->find(id: $decoded['assigned']);
        $proposals = $this->proposalRepository->findByProposalIds(proposalIds: $decoded['proposals']);

        if (!$assigned) {
            $this->logger->error(
                message: self::class . 'Unable to find user with id: ' . $decoded['assigned']
            );

            return false;
        }

        if (empty($proposals)) {
            $this->logger->error(
                message: self::class
                    . 'Unable to find any proposal with ids: '
                    . implode(separator: ', ', array: $decoded['proposals'])
            );

            return false;
        }

        $this->notifier->onRevoke(analyst: $assigned, proposals: $proposals);

        return true;
    }
}
