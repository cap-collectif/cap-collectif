<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Security\MailingListVoter;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public domain rules with real entities and observable results, without framework interaction counts.
 */
class MailingListVoterTest extends AuthorizationTestCase
{
    /** @dataProvider unprivilegedViewers */
    public function testAnonymousAndBasicUsersCannotViewOrDelete(bool $authenticated): void
    {
        $viewer = $authenticated ? new User() : 'anon.';
        $voter = new MailingListVoter();
        $list = (new MailingList());
        $list->setOwner(owner: null);
        $list->setIsDeletable(isDeletable: true);
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $viewer), subject: $list, attributes: [MailingListVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $viewer), subject: $list, attributes: [MailingListVoter::DELETE]));
    }

    public function testAdministratorCanViewAndDeleteOnlyDeletableLists(): void
    {
        $admin = (new User());
        $admin->addRole(role: 'ROLE_ADMIN');
        $voter = new MailingListVoter();
        $token = $this->token(user: $admin);
        $list = (new MailingList());
        $list->setIsDeletable(isDeletable: true);
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $list, attributes: [MailingListVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $list, attributes: [MailingListVoter::DELETE]));
        $protectedList = (new MailingList());
        $protectedList->setIsDeletable(isDeletable: false);
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $protectedList, attributes: [MailingListVoter::DELETE]));
    }

    public function testOwnerCanViewAndDeleteDeletableList(): void
    {
        $owner = (new User());

        $list = (new MailingList());
        $list->setOwner(owner: $owner);
        $list->setIsDeletable(isDeletable: true);
        $voter = new MailingListVoter();
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $owner), subject: $list, attributes: [MailingListVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $owner), subject: $list, attributes: [MailingListVoter::DELETE]));
    }

    /** @dataProvider organizationMemberships */
    public function testOrganizationDeletionRequiresCreatorOrAdminRightsAndADeletableList(string $role, bool $creator, bool $deletable, int $deletion): void
    {
        $user = new User();
        $organization = new Organization();
        $membership = (new OrganizationMember())->setRole(role: $role)->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $list = (new MailingList())->setOwner(owner: $organization)->setCreator(creator: $creator ? $user : new User())->setIsDeletable(isDeletable: $deletable);
        $voter = new MailingListVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $user), subject: $list, attributes: [MailingListVoter::VIEW]));
        self::assertSame($deletion, $voter->vote(token: $this->token(user: $user), subject: $list, attributes: [MailingListVoter::DELETE]));
    }

    /** @return iterable<string, array{string, bool, bool, int}> */
    public static function organizationMemberships(): iterable
    {
        yield 'ordinary member without creator rights' => [OrganizationMemberRoleType::USER, false, true, VoterInterface::ACCESS_DENIED];

        yield 'creator of a deletable list' => [OrganizationMemberRoleType::USER, true, true, VoterInterface::ACCESS_GRANTED];

        yield 'creator of a protected list' => [OrganizationMemberRoleType::USER, true, false, VoterInterface::ACCESS_DENIED];

        yield 'administrator of a deletable list' => [OrganizationMemberRoleType::ADMIN, false, true, VoterInterface::ACCESS_GRANTED];

        yield 'administrator of a protected list' => [OrganizationMemberRoleType::ADMIN, false, false, VoterInterface::ACCESS_DENIED];
    }

    /** @dataProvider mailingListCreators */
    public function testAdminProjectAdminAndOrganizationMemberCanCreate(string $role, bool $member): void
    {
        $user = (new User())->addRole(role: $role);
        if ($member) {
            $user->addMemberOfOrganization(organizationMember: (new OrganizationMember())->setUser(user: $user)->setOrganization(organization: new Organization()));
        }

        self::assertSame(VoterInterface::ACCESS_GRANTED, (new MailingListVoter())->vote(token: $this->token(user: $user), subject: new MailingList(), attributes: [MailingListVoter::CREATE]));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function mailingListCreators(): iterable
    {
        yield 'administrator' => ['ROLE_ADMIN', false];

        yield 'project administrator' => ['ROLE_PROJECT_ADMIN', false];

        yield 'organization member' => ['ROLE_USER', true];
    }

    public function testItAbstainsForUnsupportedInputs(): void
    {
        $voter = new MailingListVoter();
        $token = $this->token(user: new User());
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new MailingList(), attributes: ['unknown']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new User(), attributes: [MailingListVoter::VIEW]));
    }

    private function token(mixed $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
