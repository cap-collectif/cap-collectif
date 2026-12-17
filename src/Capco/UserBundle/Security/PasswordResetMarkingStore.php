<?php

declare(strict_types=1);

namespace Capco\UserBundle\Security;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Util\TokenGenerator;
use Symfony\Component\Workflow\Marking;
use Symfony\Component\Workflow\MarkingStore\MarkingStoreInterface;

final class PasswordResetMarkingStore implements MarkingStoreInterface
{
    public function __construct(
        private readonly TokenGenerator $tokenGenerator,
        private readonly int $tokenTtl,
    ) {}

    public function getMarking(object $subject): Marking
    {
        if (!$subject instanceof User) {
            throw new \InvalidArgumentException(message: 'Password resets require a user.');
        }

        // Expiration is derived on read so no scheduled transition is needed.
        $state = match (true) {
            null === $subject->getResetPasswordToken() => PasswordResetState::Idle,
            $subject->isPasswordRequestNonExpired(ttl: $this->tokenTtl) => PasswordResetState::Active,
            default => PasswordResetState::Expired,
        };

        $marking = new Marking();
        $marking->mark(place: $state->value);

        return $marking;
    }

    /** @param array<string, mixed> $context */
    public function setMarking(object $subject, Marking $marking, array $context = []): void
    {
        if (!$subject instanceof User) {
            throw new \InvalidArgumentException(message: 'Password resets require a user.');
        }

        if ($marking->has(place: PasswordResetState::Active->value)) {
            $subject->setResetPasswordToken(token: $this->tokenGenerator->generateToken());
            $subject->setPasswordRequestedAt(passwordRequestedAt: new \DateTime());

            return;
        }

        if (!$marking->has(place: PasswordResetState::Idle->value)) {
            throw new \LogicException(message: 'Expiration is derived from the request date.');
        }

        $subject->setResetPasswordToken(token: null);
        $subject->setPasswordRequestedAt(passwordRequestedAt: null);
    }
}
