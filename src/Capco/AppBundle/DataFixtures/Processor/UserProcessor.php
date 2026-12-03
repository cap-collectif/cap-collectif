<?php

declare(strict_types=1);

namespace Capco\AppBundle\DataFixtures\Processor;

use Capco\UserBundle\Entity\User;
use Fidry\AliceDataFixtures\ProcessorInterface;

class UserProcessor implements ProcessorInterface
{
    /**
     * @param User $object
     */
    public function preProcess(string $id, $object): void
    {
        // Password hashing is handled by UserPasswordHashListener on prePersist
    }

    /**
     * @param User $object
     */
    public function postProcess(string $id, $object): void
    {
        // Nothing to do after persistence
    }
}
