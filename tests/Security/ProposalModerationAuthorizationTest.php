<?php

declare(strict_types=1);

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Security\ProposalVoter;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/** @internal */
class ProposalModerationAuthorizationTest extends AuthorizationTestCase
{
    /** @dataProvider viewers */
    public function testPriorModerationStatusPermission(string $role, bool $allowed): void
    {
        $viewer = new User();
        $project = new Project();
        if ('global_admin' === $role) {
            $viewer->addRole(role: 'ROLE_ADMIN');
        } elseif ('project_admin' === $role) {
            $viewer->addRole(role: 'ROLE_PROJECT_ADMIN');
            $project->setOwner(owner: $viewer);
        } else {
            $organization = new Organization();
            $membership = (new OrganizationMember())->setRole(role: $role)->setUser(user: $viewer)->setOrganization(organization: $organization);
            $viewer->addMemberOfOrganization(organizationMember: $membership);
            $organization->addMember(member: $membership);
            $project->setOwner(owner: $organization);
        }

        $proposal = (new Proposal())->setRequiresPriorModeration(requiresPriorModeration: true);
        $this->attachProposalToProject(proposal: $proposal, project: $project);
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($viewer);

        self::assertSame(
            $allowed ? VoterInterface::ACCESS_GRANTED : VoterInterface::ACCESS_DENIED,
            (new ProposalVoter())->vote(token: $token, subject: $proposal, attributes: [ProposalVoter::CHANGE_STATUS])
        );
    }

    /** @return iterable<string, array{string, bool}> */
    public static function viewers(): iterable
    {
        yield 'administrator' => ['global_admin', true];

        yield 'project administrator owner' => ['project_admin', true];

        yield 'organization administrator' => [OrganizationMemberRoleType::ADMIN, false];

        yield 'organization member' => [OrganizationMemberRoleType::USER, false];
    }
}
