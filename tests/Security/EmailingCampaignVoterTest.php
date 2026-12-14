<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Security\EmailingCampaignVoter;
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
class EmailingCampaignVoterTest extends AuthorizationTestCase
{
    private const MANAGEMENT = [EmailingCampaignVoter::VIEW, EmailingCampaignVoter::EDIT, EmailingCampaignVoter::DELETE, EmailingCampaignVoter::SEND, EmailingCampaignVoter::TEST, EmailingCampaignVoter::CANCEL];

    /** @dataProvider unprivilegedViewers */
    public function testAnonymousAndBasicUsersCannotManageCampaigns(bool $authenticated): void
    {
        $voter = new EmailingCampaignVoter();
        $campaign = (new EmailingCampaign());
        $campaign->setOwner(owner: null);
        $viewer = $authenticated ? new User() : 'anon.';
        foreach (self::MANAGEMENT as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $viewer), subject: $campaign, attributes: [$attribute]));
        }
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $viewer), subject: $campaign, attributes: [EmailingCampaignVoter::CREATE]));
    }

    public function testAdministratorCanManageAnyCampaign(): void
    {
        $admin = (new User());
        $admin->addRole(role: 'ROLE_ADMIN');
        $voter = new EmailingCampaignVoter();
        $campaign = (new EmailingCampaign());
        foreach ([...self::MANAGEMENT, EmailingCampaignVoter::CREATE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $admin), subject: $campaign, attributes: [$attribute]));
        }
    }

    public function testProjectAdminCanManageTheirOwnCampaignAndCanOnlyCreateOthers(): void
    {
        $user = (new User());

        $user->addRole(role: 'ROLE_PROJECT_ADMIN');
        $voter = new EmailingCampaignVoter();
        $owned = (new EmailingCampaign());
        $owned->setOwner(owner: $user);
        foreach ([...self::MANAGEMENT, EmailingCampaignVoter::CREATE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $user), subject: $owned, attributes: [$attribute]));
        }
        $other = (new EmailingCampaign());
        $other->setOwner(owner: null);
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $user), subject: $other, attributes: [EmailingCampaignVoter::CREATE]));
        foreach (self::MANAGEMENT as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $user), subject: $other, attributes: [$attribute]));
        }
    }

    public function testOrganizationMemberCanCreateViewEditSendButCannotDelete(): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: OrganizationMemberRoleType::USER);
        $user->addMemberOfOrganization(organizationMember: $membership);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $campaign = (new EmailingCampaign());
        $campaign->setOwner(owner: $organization);

        $voter = new EmailingCampaignVoter();
        foreach ([EmailingCampaignVoter::CREATE, EmailingCampaignVoter::VIEW, EmailingCampaignVoter::EDIT, EmailingCampaignVoter::SEND, EmailingCampaignVoter::TEST, EmailingCampaignVoter::CANCEL] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $user), subject: $campaign, attributes: [$attribute]));
        }
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $user), subject: $campaign, attributes: [EmailingCampaignVoter::DELETE]));
    }

    /** @dataProvider organizationDeletionRoles */
    public function testOrganizationCreatorOrAdminCanDeleteCampaign(string $role): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: $role);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $campaign = (new EmailingCampaign());
        $campaign->setOwner(owner: $organization);
        $campaign->setCreator(creator: OrganizationMemberRoleType::USER === $role ? $user : new User());

        self::assertSame(VoterInterface::ACCESS_GRANTED, (new EmailingCampaignVoter())->vote(token: $this->token(user: $user), subject: $campaign, attributes: [EmailingCampaignVoter::DELETE]));
    }

    public function testItAbstainsForUnsupportedInputs(): void
    {
        $voter = new EmailingCampaignVoter();
        $token = $this->token(user: new User());
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new EmailingCampaign(), attributes: ['unknown']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new User(), attributes: [EmailingCampaignVoter::CREATE]));
    }

    private function token(mixed $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
