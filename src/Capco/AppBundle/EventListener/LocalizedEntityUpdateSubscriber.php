<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Model\TranslationInterface;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Event\LifecycleEventArgs;
use Doctrine\ORM\Events;

class LocalizedEntityUpdateSubscriber implements EventSubscriber
{
    public function getSubscribedEvents()
    {
        return [Events::postUpdate];
    }

    public function postUpdate(LifecycleEventArgs $args): void
    {
        $entity = $args->getEntity();
        if ($entity instanceof TranslationInterface) {
            $translatable = $entity->getTranslatable();
            if (method_exists(object_or_class: $translatable, method: 'setUpdatedAt')) {
                $translatable->setUpdatedAt(new \DateTime());
                $args->getEntityManager()->persist(entity: $translatable);
                $args->getEntityManager()->flush();
            }
        }
    }
}
