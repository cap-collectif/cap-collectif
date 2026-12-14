<?php

namespace Capco\AppBundle\MessageHandler;

use Capco\AppBundle\Entity\AppLog;
use Capco\AppBundle\Message\AppLogMessage;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(fromTransport: 'async', handles: AppLogMessage::class)]
class AppLogMessageHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository
    ) {}

    public function __invoke(AppLogMessage $message): void
    {
        $userId = $message->getUserId();

        $user = $this->userRepository->findOneBy(criteria: ['id' => $userId]);

        if (null === $user) {
            throw new \RuntimeException(message: sprintf('User %s not found', $userId));
        }

        $logAction = new AppLog();
        $logAction->setActionType(actionType: $message->getActionType());
        $logAction->setDescription(description: $message->getDescription());
        $logAction->setEntityType(entityType: $message->getEntityType());
        $logAction->setEntityId(entityId: $message->getEntityId());
        $logAction->setUser(user: $user);
        $logAction->setCreatedAt(createdAt: new \DateTime());
        $logAction->setIp(ip: $message->getIp());

        $this->entityManager->persist($logAction);
        $this->entityManager->flush();
    }
}
