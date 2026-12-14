<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Security\ProjectVoter;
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
class ProjectVoterTest extends AuthorizationTestCase
{
    private const MANAGEMENT_ATTRIBUTES = [ProjectVoter::VIEW, ProjectVoter::EDIT, ProjectVoter::DELETE, ProjectVoter::EXPORT, ProjectVoter::CREATE_PROPOSAL_FROM_BO, ProjectVoter::DUPLICATE];

    public function testAnonymousCannotManageOrCreateProjects(): void
    {
        $token = $this->token(user: 'anon.');
        $voter = new ProjectVoter();
        $project = (new Project());
        foreach ([...self::MANAGEMENT_ATTRIBUTES, ProjectVoter::CREATE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $project, attributes: [$attribute]));
        }
    }

    public function testAdministratorCanPerformEveryProjectAction(): void
    {
        $admin = (new User());
        $admin->addRole(role: 'ROLE_ADMIN');
        $voter = new ProjectVoter();
        $token = $this->token(user: $admin);
        $project = (new Project());
        foreach ([...self::MANAGEMENT_ATTRIBUTES, ProjectVoter::CREATE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $project, attributes: [$attribute]));
        }
    }

    public function testProjectAdminCanManageTheirOwnProjectOnly(): void
    {
        $admin = (new User());

        $admin->addRole(role: 'ROLE_PROJECT_ADMIN');
        $token = $this->token(user: $admin);
        $owned = (new Project());
        $owned->setOwner(owner: $admin);
        $voter = new ProjectVoter();
        foreach (self::MANAGEMENT_ATTRIBUTES as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $owned, attributes: [$attribute]));
        }
        $other = (new Project());
        $other->setOwner(owner: null);
        foreach (self::MANAGEMENT_ATTRIBUTES as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $other, attributes: [$attribute]));
        }
    }

    public function testOrganizationMemberCanCreateAndManageButNotDeleteProject(): void
    {
        $member = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: OrganizationMemberRoleType::USER);
        $member->addMemberOfOrganization(organizationMember: $membership);
        $owner = (new Organization());
        $membership->setUser(user: $member)->setOrganization(organization: $owner);
        $owner->addMember(member: $membership);
        $project = (new Project());
        $project->setOwner(owner: $owner);

        $voter = new ProjectVoter();
        $token = $this->token(user: $member);
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $project, attributes: [ProjectVoter::CREATE]));
        foreach ([ProjectVoter::VIEW, ProjectVoter::EDIT, ProjectVoter::EXPORT, ProjectVoter::CREATE_PROPOSAL_FROM_BO, ProjectVoter::DUPLICATE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $project, attributes: [$attribute]));
        }
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $project, attributes: [ProjectVoter::DELETE]));
    }

    /** @dataProvider organizationDeletionRoles */
    public function testOrganizationAdminOrProjectCreatorCanDeleteProject(string $role): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: $role);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $project = (new Project());
        $project->setOwner(owner: $organization);
        $project->setCreator(creator: OrganizationMemberRoleType::USER === $role ? $user : new User());

        self::assertSame(VoterInterface::ACCESS_GRANTED, (new ProjectVoter())->vote(token: $this->token(user: $user), subject: $project, attributes: [ProjectVoter::DELETE]));
    }

    public function testRandomUserCannotManageAnotherOrganizationsProjectAndUnsupportedInputsAbstain(): void
    {
        $user = (new User());

        $project = (new Project());
        $project->setOwner(owner: null);
        $voter = new ProjectVoter();
        foreach ([...self::MANAGEMENT_ATTRIBUTES, ProjectVoter::CREATE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $user), subject: $project, attributes: [$attribute]));
        }
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $this->token(user: $user), subject: $project, attributes: ['unknown']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $this->token(user: $user), subject: new Post(), attributes: [ProjectVoter::VIEW]));
    }

    private function token(mixed $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
