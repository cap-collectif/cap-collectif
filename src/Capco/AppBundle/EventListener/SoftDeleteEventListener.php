<?php

namespace Capco\AppBundle\EventListener;

use Doctrine\ORM\Event\PreFlushEventArgs;

class SoftDeleteEventListener
{
    public function preFlush(PreFlushEventArgs $event)
    {
        $em = $event->getEntityManager();
        foreach ($em->getUnitOfWork()->getScheduledEntityDeletions() as $object) {
            if (method_exists(object_or_class: $object, method: 'getDeletedAt')) {
                if ($object->getDeletedAt() instanceof \DateTime) {
                    continue;
                }
                $object->setDeletedAt(new \DateTime());
                $em->merge(entity: $object);
                $em->persist(entity: $object);
            }
        }
    }
}
