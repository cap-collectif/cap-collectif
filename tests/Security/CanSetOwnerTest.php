<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Security\CanSetOwner;
use Capco\UserBundle\Entity\User;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public domain rules with real entities and observable results, without framework interaction counts.
 */
class CanSetOwnerTest extends AuthorizationTestCase
{
    public function testAdminCanSetAnyOwner(): void
    {
        $viewer = (new User());
        $viewer->addRole(role: 'ROLE_ADMIN');

        self::assertTrue(CanSetOwner::check(owner: new User(), viewer: $viewer));
        self::assertTrue(CanSetOwner::check(owner: new Organization(), viewer: $viewer));
    }

    public function testUserCanSetThemselfAsOwner(): void
    {
        $viewer = (new User());

        self::assertTrue(CanSetOwner::check(owner: $viewer, viewer: $viewer));
    }

    public function testUserCannotSetAnotherUserAsOwner(): void
    {
        $viewer = (new User());

        self::assertFalse(CanSetOwner::check(owner: new User(), viewer: $viewer));
    }

    public function testOrganizationMemberCanSetOrganizationAsOwner(): void
    {
        $viewer = (new User());

        $organization = (new Organization());
        $organization->addMember(member: (new OrganizationMember())->setUser(user: $viewer)->setOrganization(organization: $organization));

        self::assertTrue(CanSetOwner::check(owner: $organization, viewer: $viewer));
    }

    public function testNonMemberCannotSetOrganizationAsOwner(): void
    {
        $viewer = (new User());

        $organization = (new Organization());

        self::assertFalse(CanSetOwner::check(owner: $organization, viewer: $viewer));
    }
}
