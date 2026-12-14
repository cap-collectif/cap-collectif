<?php

namespace Capco\AppBundle\Processor\Proposal;

use Capco\AppBundle\Notifier\ProposalNotifier;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class ProposalDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProposalRepository $proposalRepository,
        private readonly UserRepository $userRepository,
        private readonly ProposalNotifier $notifier,
        private readonly LoggerInterface $logger
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);

        // Disable the built-in softdelete
        $filters = $this->em->getFilters();
        if ($filters->isEnabled(name: 'softdeleted')) {
            $filters->disable(name: 'softdeleted');
        }

        $proposal = $this->proposalRepository->find(id: $json['proposalId']);
        $supervisor
            = isset($json['supervisorId']) && $json['supervisorId']
                ? $this->userRepository->find(id: $json['supervisorId'])
                : null;
        $decisionMaker
            = isset($json['decisionMakerId']) && $json['decisionMakerId']
                ? $this->userRepository->find(id: $json['decisionMakerId'])
                : null;

        if (!$filters->isEnabled(name: 'softdeleted')) {
            $filters->enable(name: 'softdeleted');
        }

        if (!$proposal) {
            $this->logger->error(
                message: self::class . ' - Unable to find proposal with id: ' . $json['proposalId']
            );

            return false;
        }

        $this->notifier->onDelete(proposal: $proposal, supervisor: $supervisor, decisionMaker: $decisionMaker);

        return true;
    }
}
