<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Traits\ModerableTrait;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\Event\PreFlushEventArgs;

class ModerationTokenListener
{
    final public const REFERENCE_TRAIT = ModerableTrait::class;

    public function __construct(
        private readonly TokenGenerator $tokenGenerator
    ) {}

    public function preFlush(PreFlushEventArgs $args)
    {
        $om = $args->getEntityManager();
        $uow = $args->getEntityManager()->getUnitOfWork();

        foreach ($uow->getScheduledEntityInsertions() as $entityInsertion) {
            $classMetaData = $om->getClassMetadata(className: $entityInsertion::class);

            // if entity has Moderabble Trait & has not already a moderation_token (specific case in fixtures)
            if (
                $this->hasTrait(reflectionClass: $classMetaData->getReflectionClass())
                && !$entityInsertion->getModerationToken()
            ) {
                $token = $this->tokenGenerator->generateToken();
                $entityInsertion->setModerationToken($token);
            }
        }
    }

    private function hasTrait(\ReflectionClass $reflectionClass): bool
    {
        if (\in_array(needle: self::REFERENCE_TRAIT, haystack: $reflectionClass->getTraitNames(), strict: true)) {
            return true;
        }

        return false;
    }
}
