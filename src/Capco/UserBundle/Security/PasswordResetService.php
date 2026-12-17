<?php

declare(strict_types=1);

namespace Capco\UserBundle\Security;

use Capco\UserBundle\DTO\AccountConfirmationResult;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Workflow\Exception\NotEnabledTransitionException;
use Symfony\Component\Workflow\WorkflowInterface;

final class PasswordResetService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly WorkflowInterface $workflow,
        private readonly AccountConfirmationService $accountConfirmation,
    ) {}

    public function findUserByToken(string $token): ?User
    {
        $user = $this->users->findOneBy(criteria: ['resetPasswordToken' => $token]);

        return $user && $this->matchesToken(user: $user, token: $token) ? $user : null;
    }

    public function hasActiveResetRequest(User $user): bool
    {
        return $this->workflow->can(subject: $user, transitionName: PasswordResetTransition::Consume->value);
    }

    /** Called under the account confirmation lock, before the user is flushed. */
    public function prepareInitialPasswordRequest(User $user): void
    {
        if (!$this->hasActiveResetRequest(user: $user)) {
            $this->workflow->apply(subject: $user, transitionName: PasswordResetTransition::Issue->value);
        }
    }

    /** @param callable(User): void $send */
    public function sendResetLink(User $user, callable $send): void
    {
        $recipient = $this->em->getConnection()->transactional(func: function () use ($user): ?User {
            $lockedUser = $this->refreshForUpdate(id: $user->getId());
            if (!$lockedUser || !$this->transition(user: $lockedUser, transition: PasswordResetTransition::Issue)) {
                return null;
            }

            $this->em->flush();

            return $lockedUser;
        });

        if (null === $recipient) {
            return;
        }

        $issuedToken = $recipient->getResetPasswordToken();

        try {
            $send($recipient);
        } catch (\Throwable $error) {
            if (null !== $issuedToken) {
                $this->cancelRequest(userId: $recipient->getId(), issuedToken: $issuedToken);
            }

            throw $error;
        }
    }

    public function resetPassword(User $user, string $token, string $password): bool
    {
        $confirmation = $this->em->getConnection()->transactional(func: function () use ($user, $token, $password): ?AccountConfirmationResult {
            // Read the current token under the same row lock used to issue replacements.
            $lockedUser = $this->refreshForUpdate(id: $user->getId());
            if (!$lockedUser || !$this->matchesToken(user: $lockedUser, token: $token)) {
                return null;
            }
            if (!$this->transition(user: $lockedUser, transition: PasswordResetTransition::Consume)) {
                return null;
            }

            $confirmation = $this->accountConfirmation->confirm(user: $lockedUser);
            $lockedUser->setPlainPassword(plainPassword: $password);
            $this->em->flush();

            return $confirmation;
        });

        if (null === $confirmation) {
            return false;
        }

        $this->accountConfirmation->publishAfterCommit(confirmation: $confirmation);

        return true;
    }

    private function cancelRequest(string $userId, string $issuedToken): void
    {
        $this->em->transactional(func: function () use ($userId, $issuedToken): void {
            // A newer request may already have replaced this one during delivery.
            $current = $this->refreshForUpdate(id: $userId);
            if ($current && $this->matchesToken(user: $current, token: $issuedToken)) {
                $this->workflow->apply(subject: $current, transitionName: PasswordResetTransition::Cancel->value);
            }
        });
    }

    private function refreshForUpdate(string $id): ?User
    {
        // Doctrine 2.10 forwards the lock mode to the persister's refresh only through find().
        $user = $this->users->find(id: $id, lockMode: LockMode::PESSIMISTIC_WRITE);
        if (null === $user) {
            return null;
        }

        // A refresh can leave a deleted row's managed instance in the identity map.
        return $this->users->findOneBy(criteria: ['id' => $id]);
    }

    private function transition(User $user, PasswordResetTransition $transition): bool
    {
        try {
            $this->workflow->apply(subject: $user, transitionName: $transition->value);
        } catch (NotEnabledTransitionException) {
            return false;
        }

        return true;
    }

    private function matchesToken(User $user, string $token): bool
    {
        $current = $user->getResetPasswordToken();

        return null !== $current && hash_equals(known_string: $current, user_string: $token);
    }
}
