<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Service\MediaAccessResolver;
use Capco\AppBundle\Service\MediaManager;
use Capco\UserBundle\Entity\User;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;

class MediaSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly MediaManager $mediaManager,
        private readonly MediaAccessResolver $mediaAccess
    ) {}

    public function getSubscribedEvents(): array
    {
        return [
            Events::preUpdate,
        ];
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getEntity();

        if (!$entity instanceof User) {
            return;
        }

        $changeSet = $args->getEntityChangeSet();
        $mediaChanges = $changeSet['media'] ?? null;

        if (!$mediaChanges) {
            return;
        }

        [$oldValue, $newValue] = $mediaChanges;

        if ($oldValue instanceof Media && '1' !== $oldValue->getMetadataValue(name: 'historical_public_original') && null === $newValue && !$this->mediaAccess->isPrivate(media: $oldValue)) {
            $this->mediaManager->removeWithFileIfFileExists(media: $oldValue);
        }
    }
}
