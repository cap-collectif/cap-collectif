<?php

namespace Capco\Tests\GraphQL\Resolver;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\GraphQL\Resolver\UserIsGrantedResolver;
use Capco\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public domain rules with real entities and observable results, without framework interaction counts.
 */
class UserIsGrantedResolverTest extends TestCase
{
    public function testAclCanBeDisabledByContext(): void
    {
        self::assertTrue($this->resolver(token: null)->isGranted(user: null, viewer: null, context: new \ArrayObject(array: ['disable_acl' => true])));
    }

    public function testNonUserCannotBeGrantedAccess(): void
    {
        self::assertFalse($this->resolver(token: null)->isGranted(user: 'anon.'));
    }

    public function testViewerCanAccessTheirOwnProfile(): void
    {
        $viewer = $this->user(id: '1', roles: ['ROLE_USER']);
        self::assertTrue($this->resolver(token: $this->tokenFor(user: $viewer))->isGranted(user: $viewer, viewer: $viewer));
    }

    public function testAdministratorCanAccessOtherProfile(): void
    {
        $admin = $this->user(id: '1', roles: ['ROLE_ADMIN']);
        self::assertTrue($this->resolver(token: $this->tokenFor(user: $admin))->isGranted(user: $admin));
    }

    public function testViewerCannotAccessAnotherUserProfile(): void
    {
        $viewer = $this->user(id: '1', roles: ['ROLE_USER']);
        $subject = $this->user(id: '3', roles: ['ROLE_USER']);
        self::assertFalse($this->resolver(token: $this->tokenFor(user: $viewer))->isGranted(user: $subject, viewer: $viewer));
    }

    public function testConnectedUserCannotAccessUnrelatedProfile(): void
    {
        $connected = $this->user(id: '2', roles: ['ROLE_USER']);
        $subject = $this->user(id: '3', roles: ['ROLE_USER']);
        self::assertFalse($this->resolver(token: $this->tokenFor(user: $connected))->isGranted(user: $subject));
    }

    public function testMembersOfSameOrganizationCanAccessEachOther(): void
    {
        $viewer = $this->user(id: '1', roles: ['ROLE_USER'], organizationId: 'org-1');
        $subject = $this->user(id: '3', roles: ['ROLE_USER'], organizationId: 'org-1');
        self::assertTrue($this->resolver(token: $this->tokenFor(user: $viewer))->isGranted(user: $subject, viewer: $viewer));
    }

    public function testMembersOfDifferentOrganizationsCannotAccessEachOther(): void
    {
        $viewer = $this->user(id: '1', roles: ['ROLE_USER'], organizationId: 'org-1');
        $subject = $this->user(id: '3', roles: ['ROLE_USER'], organizationId: 'org-2');
        self::assertFalse($this->resolver(token: $this->tokenFor(user: $viewer))->isGranted(user: $subject, viewer: $viewer));
    }

    public function testIsViewerMatchesTheRequestedUser(): void
    {
        $viewer = $this->user(id: '1', roles: ['ROLE_USER']);
        $subject = $this->user(id: '1', roles: ['ROLE_USER']);
        self::assertTrue($this->resolver(token: $this->tokenFor(user: $viewer))->isViewer(user: $viewer, viewer: $subject));
    }

    public function testIsViewerRejectsAnotherUser(): void
    {
        $viewer = $this->user(id: '1', roles: ['ROLE_USER']);
        $subject = $this->user(id: '2', roles: ['ROLE_USER']);
        self::assertFalse($this->resolver(token: $this->tokenFor(user: $viewer))->isViewer(user: $viewer, viewer: $subject));
    }

    private function resolver(?TokenInterface $token): UserIsGrantedResolver
    {
        $storage = $this->createStub(TokenStorageInterface::class);
        $storage->method('getToken')->willReturn($token);

        return new UserIsGrantedResolver(tokenStorage: $storage, logger: $this->createStub(LoggerInterface::class));
    }

    private function tokenFor(User $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }

    /** @param list<string> $roles */
    private function user(string $id, array $roles, ?string $organizationId = null): User
    {
        $user = (new User())->setId(id: $id)->setRoles(roles: $roles);
        if (null !== $organizationId) {
            $organization = (new Organization())->setId(id: $organizationId);
            $member = (new OrganizationMember())->setUser(user: $user)->setOrganization(organization: $organization)->setRole(role: 'user');
            $organization->addMember(member: $member);
            $user->addMemberOfOrganization(organizationMember: $member);
        }

        return $user;
    }
}
