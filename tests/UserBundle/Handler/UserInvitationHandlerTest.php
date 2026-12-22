<?php

namespace Capco\Tests\UserBundle\Handler;

use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\UserGroup;
use Capco\AppBundle\Entity\UserInvite;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class UserInvitationHandlerTest extends IdentityWebTestCase
{
    /**
     * @dataProvider invitations
     *
     * @param list<string> $roles
     */
    public function testRegistrationAppliesOnlyEligibleInvitationRolesAndGroups(string $kind, bool $feature, array $roles, bool $confirmed): void
    {
        $email = $this->uniqueEmail();
        $group = (new Group())->setTitle(title: 'Invited group')->setDescription(description: 'Registration membership');
        $this->em->persist($group);
        $this->setFeature(feature: 'project_admin', enabled: $feature);
        $invitation = null;
        if ('none' !== $kind) {
            $invitation = (new UserInvite())->setEmail(email: $email)->setToken(token: 'invitation-' . bin2hex(string: random_bytes(length: 8)))->setIsAdmin(isAdmin: 'admin' === $kind)->setIsProjectAdmin(isProjectAdmin: 'project admin' === $kind)->setExpiresAt(expiresAt: new \DateTime(datetime: 'expired' === $kind ? '2000-01-01' : '2100-01-01'))->setGroups(groups: new ArrayCollection(elements: [$group]));
            $this->em->persist($invitation);
        }
        $this->em->flush();
        $groupId = $group->getId();
        $result = $this->register(email: $email, invitationToken: $invitation?->getToken());
        self::assertNull($result['errorsCode']);
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]);
        self::assertNotNull($user);
        self::assertSame($confirmed, $user->isEmailConfirmed());
        self::assertSame($roles, $user->getRoles());
        $memberships = $this->em->getRepository(UserGroup::class)->findBy(criteria: ['user' => $user]);
        self::assertCount($confirmed ? 1 : 0, $memberships);
        if ($confirmed) {
            self::assertSame($groupId, $memberships[0]->getGroup()->getId());
            self::assertNotNull($this->em->getRepository(UserInvite::class)->findOneBy(criteria: ['email' => $email]));
        }
    }

    /** @return iterable<string, array{string, bool, list<string>, bool}> */
    public static function invitations(): iterable
    {
        yield 'regular' => ['regular', false, ['ROLE_USER'], true];

        yield 'administrator' => ['admin', false, ['ROLE_USER', 'ROLE_ADMIN'], true];

        yield 'project administrator enabled' => ['project admin', true, ['ROLE_USER', 'ROLE_PROJECT_ADMIN'], true];

        yield 'project administrator disabled' => ['project admin', false, ['ROLE_USER'], true];

        yield 'without invitation' => ['none', false, ['ROLE_USER'], false];

        yield 'expired invitation' => ['expired', false, ['ROLE_USER'], false];
    }

    /** @dataProvider invalidInvitations */
    public function testRegistrationWithoutValidInvitationDoesNotApplyAdminPrivileges(?string $token, bool $expired): void
    {
        $email = $this->uniqueEmail();
        $invitation = (new UserInvite())
            ->setEmail(email: $email)
            ->setToken(token: 'expected-token')
            ->setIsAdmin(isAdmin: true)
            ->setIsProjectAdmin(isProjectAdmin: false)
            ->setExpiresAt(expiresAt: new \DateTime(datetime: $expired ? '2000-01-01' : '2100-01-01'))
        ;
        $this->em->persist($invitation);
        $this->em->flush();

        $result = $this->register(email: $email, invitationToken: $token);
        self::assertNull($result['errorsCode']);
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]);
        self::assertNotNull($user);
        self::assertFalse($user->isEmailConfirmed());
        self::assertSame(['ROLE_USER'], $user->getRoles());
    }

    /** @return iterable<string, array{?string, bool}> */
    public static function invalidInvitations(): iterable
    {
        yield 'missing token' => [null, false];

        yield 'incorrect token' => ['incorrect-token', false];

        yield 'expired token' => ['expected-token', true];
    }
}
