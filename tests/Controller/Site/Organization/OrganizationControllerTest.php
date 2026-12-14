<?php

namespace Capco\Tests\Controller\Site\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Entity\UserInvite;
use Capco\Tests\IdentityWebTestCase;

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
final class OrganizationControllerTest extends IdentityWebTestCase
{
    public function testInvitationWithDifferentEmailCasingLinksAndAuthenticatesTheExistingAccount(): void
    {
        $admin = $this->account()->setRoles(roles: ['ROLE_ADMIN']);
        $invitee = $this->account();
        $inviteeId = $invitee->getId();
        $email = $invitee->getEmail();
        $organization = (new Organization())->setTitle(title: 'Case-insensitive invitation')->setBody(body: 'Invitation context')->setEmail(email: $this->uniqueEmail());
        $this->em->persist($organization);
        $this->em->flush();
        $organizationId = $organization->getId();
        $this->login(email: $admin->getEmail());

        $payload = $this->graphql(query: 'mutation($input: InviteOrganizationMemberInput!) { inviteOrganizationMember(input: $input) { errorCode invitation { user { id } } } }', variables: ['input' => [
            'organizationId' => base64_encode(string: 'Organization:' . $organizationId),
            'email' => strtoupper(string: (string) $email),
            'role' => 'USER',
        ]])['inviteOrganizationMember'];

        self::assertNull($payload['errorCode']);
        self::assertSame(base64_encode(string: 'User:' . $inviteeId), $payload['invitation']['user']['id']);
        $this->em->clear();
        $invitation = $this->em->getRepository(PendingOrganizationInvitation::class)->findOneBy(criteria: ['organization' => $organizationId, 'user' => $inviteeId]);
        self::assertInstanceOf(PendingOrganizationInvitation::class, $invitation);
        $token = $invitation->getToken();
        $invitationId = $invitation->getId();
        self::assertCount(0, $this->em->getRepository(UserInvite::class)->findBy(criteria: ['organization' => $organizationId]));
        $this->logout();

        $this->browser->request(method: 'GET', uri: '/invitation/organization/' . $token);

        self::assertSame('/admin-next/projects', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: true, userId: $inviteeId);
        $this->em->clear();
        $member = $this->em->getRepository(OrganizationMember::class)->findOneBy(criteria: ['organization' => $organizationId, 'user' => $inviteeId]);
        self::assertInstanceOf(OrganizationMember::class, $member);
        self::assertSame('user', $member->getRole());
        self::assertNull($this->em->find(className: PendingOrganizationInvitation::class, id: $invitationId));
        self::assertSame($email, $this->reload(id: $inviteeId)->getEmail());
    }

    /** @dataProvider invitationViewers */
    public function testInvitationChangesOnlyTheIntendedMembership(string $viewer, string $role, bool $knownToken, bool $accepted): void
    {
        $invitee = $this->account();
        $other = $this->account();
        $organization = (new Organization())->setTitle(title: 'Invited organization')->setBody(body: 'Invitation context')->setEmail(email: $this->uniqueEmail());
        $invitation = (new PendingOrganizationInvitation())->setUser(user: $invitee)->setOrganization(organization: $organization)->setRole(role: $role)->setCreator(creator: $invitee)->setExpiresAt(expiresAt: new \DateTime(datetime: '2100-01-01'))->setToken(token: bin2hex(string: random_bytes(length: 16)));
        $otherInvitation = (new PendingOrganizationInvitation())->setUser(user: $other)->setOrganization(organization: $organization)->setRole(role: 'admin')->setCreator(creator: $invitee)->setExpiresAt(expiresAt: new \DateTime(datetime: '2100-01-01'))->setToken(token: bin2hex(string: random_bytes(length: 16)));
        $this->em->persist($organization);
        $this->em->persist($invitation);
        $this->em->persist($otherInvitation);
        $this->em->flush();
        $id = $invitation->getId();
        $otherInvitationId = $otherInvitation->getId();
        $otherToken = $otherInvitation->getToken();
        $organizationId = $organization->getId();
        $inviteeId = $invitee->getId();
        $otherId = $other->getId();
        if ('anonymous' !== $viewer) {
            $this->login(email: 'invitee' === $viewer ? $invitee->getEmail() : $other->getEmail());
        }

        $this->browser->request(method: 'GET', uri: '/invitation/organization/' . ($knownToken ? $invitation->getToken() : bin2hex(string: random_bytes(length: 16))));

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame($accepted ? '/admin-next/projects' : '/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: $accepted || 'anonymous' !== $viewer, userId: $accepted || 'invitee' === $viewer ? $inviteeId : $otherId);
        $this->em->clear();
        $member = $this->em->getRepository(OrganizationMember::class)->findOneBy(criteria: ['organization' => $organizationId, 'user' => $inviteeId]);
        if ($accepted) {
            self::assertInstanceOf(OrganizationMember::class, $member);
            self::assertSame($role, $member->getRole());
            self::assertNull($this->em->find(className: PendingOrganizationInvitation::class, id: $id)?->getId());
        } else {
            self::assertNull($member?->getId());
            self::assertNotNull($this->em->find(className: PendingOrganizationInvitation::class, id: $id));
        }
        self::assertCount($accepted ? 1 : 0, $this->em->getRepository(OrganizationMember::class)->findBy(criteria: ['organization' => $organizationId]));
        $pending = $this->em->find(className: PendingOrganizationInvitation::class, id: $otherInvitationId);
        self::assertInstanceOf(PendingOrganizationInvitation::class, $pending);
        self::assertSame($otherToken, $pending->getToken());
        self::assertSame('admin', $pending->getRole());
        self::assertSame($otherId, $pending->getUser()->getId());
    }

    /** @return iterable<string, array{string, string, bool, bool}> */
    public static function invitationViewers(): iterable
    {
        yield 'connected invitee joins as member' => ['invitee', 'user', true, true];

        yield 'connected invitee joins as administrator' => ['invitee', 'admin', true, true];

        yield 'anonymous invitee is logged in as member' => ['anonymous', 'user', true, true];

        yield 'anonymous invitee is logged in as administrator' => ['anonymous', 'admin', true, true];

        yield 'other account refused' => ['other', 'admin', true, false];

        yield 'unknown token refused' => ['anonymous', 'user', false, false];
    }
}
