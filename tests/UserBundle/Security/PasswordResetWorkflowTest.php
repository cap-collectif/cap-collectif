<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Security;

use Capco\UserBundle\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the configured reset policy on an in-memory account.
 */
final class PasswordResetWorkflowTest extends KernelTestCase
{
    public function testExpiryChangesTheAvailableTransitionsWithoutAWrite(): void
    {
        $workflow = self::getContainer()->get(id: 'state_machine.password_reset');
        self::assertInstanceOf(WorkflowInterface::class, $workflow);
        $ttl = (int) self::getContainer()->getParameter(name: 'user.resetting.token_ttl');
        $user = new User();

        self::assertTrue($workflow->can(subject: $user, transitionName: 'issue'));
        self::assertFalse($workflow->can(subject: $user, transitionName: 'consume'));
        self::assertFalse($workflow->can(subject: $user, transitionName: 'cancel'));

        $workflow->apply(subject: $user, transitionName: 'issue');
        self::assertFalse($workflow->can(subject: $user, transitionName: 'issue'));
        self::assertTrue($workflow->can(subject: $user, transitionName: 'consume'));
        self::assertTrue($workflow->can(subject: $user, transitionName: 'cancel'));

        $user->setPasswordRequestedAt(passwordRequestedAt: (new \DateTime())->setTimestamp(timestamp: time() - $ttl - 1));
        self::assertTrue($workflow->can(subject: $user, transitionName: 'issue'));
        self::assertFalse($workflow->can(subject: $user, transitionName: 'consume'));
        self::assertTrue($workflow->can(subject: $user, transitionName: 'cancel'));

        $workflow->apply(subject: $user, transitionName: 'cancel');
        self::assertNull($user->getResetPasswordToken());
        self::assertNull($user->getPasswordRequestedAt());
    }
}
