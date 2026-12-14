<?php

declare(strict_types=1);

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/** @internal */
class ProjectPriorModerationAuthorizationTest extends TestCase
{
    /** @dataProvider viewers */
    public function testPermission(string $role, bool $allowed): void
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
            $organization->addMember(member: $membership);
            $project->setOwner(owner: $organization);
        }

        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($viewer);
        self::assertSame(
            $allowed ? VoterInterface::ACCESS_GRANTED : VoterInterface::ACCESS_DENIED,
            (new ProjectVoter())->vote(token: $token, subject: $project, attributes: [ProjectVoter::CHANGE_PRIOR_MODERATION])
        );
    }

    /** @return iterable<string, array{string, bool}> */
    public static function viewers(): iterable
    {
        yield 'platform admin' => ['global_admin', true];

        yield 'project owner' => ['project_admin', true];

        yield 'organization admin' => [OrganizationMemberRoleType::ADMIN, true];

        yield 'organization member' => [OrganizationMemberRoleType::USER, false];
    }
}
