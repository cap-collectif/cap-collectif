<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Security\ProposalFormVoter;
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
class ProposalFormVoterTest extends AuthorizationTestCase
{
    private const ACTIONS = [ProposalFormVoter::VIEW, ProposalFormVoter::EDIT, ProposalFormVoter::DUPLICATE, ProposalFormVoter::IMPORT_PROPOSALS];

    public function testAnonymousCannotUseProposalFormActions(): void
    {
        $voter = new ProposalFormVoter();
        foreach ([...self::ACTIONS, ProposalFormVoter::CREATE, ProposalFormVoter::DELETE] as $action) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: 'anon.'), subject: new ProposalForm(), attributes: [$action]));
        }
    }

    public function testAdminCanUseAllProposalFormActions(): void
    {
        $admin = (new User());
        $admin->addRole(role: 'ROLE_ADMIN');
        $voter = new ProposalFormVoter();
        foreach ([...self::ACTIONS, ProposalFormVoter::CREATE, ProposalFormVoter::DELETE] as $action) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $admin), subject: new ProposalForm(), attributes: [$action]));
        }
    }

    public function testProjectAdminCanAccessOwnedFormsOnly(): void
    {
        $admin = (new User());

        $admin->addRole(role: 'ROLE_PROJECT_ADMIN');
        $owned = (new ProposalForm());
        $owned->setOwner(owner: $admin);
        $other = (new ProposalForm());
        $other->setOwner(owner: null);
        $voter = new ProposalFormVoter();
        foreach ([...self::ACTIONS, ProposalFormVoter::DELETE] as $action) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $admin), subject: $owned, attributes: [$action]));
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $admin), subject: $other, attributes: [$action]));
        }
    }

    public function testOrganizationMemberCanCreateViewEditAndDuplicateButCannotDelete(): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: OrganizationMemberRoleType::USER);
        $user->addMemberOfOrganization(organizationMember: $membership);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $form = (new ProposalForm());
        $form->setOwner(owner: $organization);

        $voter = new ProposalFormVoter();
        foreach ([ProposalFormVoter::CREATE, ProposalFormVoter::VIEW, ProposalFormVoter::EDIT, ProposalFormVoter::DUPLICATE] as $action) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $user), subject: $form, attributes: [$action]));
        }
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $user), subject: $form, attributes: [ProposalFormVoter::DELETE]));
    }

    /** @dataProvider organizationDeletionRoles */
    public function testOrganizationCreatorOrAdminCanDeleteProposalForm(string $role): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: $role);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $form = (new ProposalForm());
        $form->setOwner(owner: $organization);
        $form->setCreator(creator: OrganizationMemberRoleType::USER === $role ? $user : new User());
        self::assertSame(VoterInterface::ACCESS_GRANTED, (new ProposalFormVoter())->vote(token: $this->token(user: $user), subject: $form, attributes: [ProposalFormVoter::DELETE]));
    }

    public function testItAbstainsForUnsupportedSubjectsAndAttributes(): void
    {
        $voter = new ProposalFormVoter();
        $token = $this->token(user: new User());
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new ProposalForm(), attributes: ['unknown']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new Proposal(), attributes: [ProposalFormVoter::EDIT]));
    }

    private function token(mixed $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
