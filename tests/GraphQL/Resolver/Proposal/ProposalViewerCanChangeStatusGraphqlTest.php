<?php

declare(strict_types=1);

namespace Capco\Tests\GraphQL\Resolver\Proposal;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\Tests\IdentityWebTestCase;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class ProposalViewerCanChangeStatusGraphqlTest extends IdentityWebTestCase
{
    /** @dataProvider viewers */
    public function testGraphqlReturnsTheStatusPermissionForTheViewer(string $role, bool $allowed): void
    {
        $viewer = $this->account();
        $author = $this->account();
        $form = $this->em->find(className: ProposalForm::class, id: 'priorModerationForm');
        self::assertNotNull($form);
        $project = $form->getStep()->getProject();

        if ('global_admin' === $role || 'admin_unconfirmed' === $role) {
            $viewer->addRole(role: 'ROLE_ADMIN');
            if ('admin_unconfirmed' === $role) {
                $author->setConfirmationToken(confirmationToken: 'not-yet-confirmed');
            }
        } elseif ('super_admin' === $role) {
            $viewer->addRole(role: 'ROLE_SUPER_ADMIN');
        } elseif ('project_admin' === $role) {
            $viewer->addRole(role: 'ROLE_PROJECT_ADMIN');
            $project->setOwner(owner: $viewer);
        } else {
            $organization = (new Organization())->setTitle(title: 'GraphQL moderation test');
            $membership = (new OrganizationMember())->setRole(role: $role)->setUser(user: $viewer)->setOrganization(organization: $organization);
            $viewer->addMemberOfOrganization(organizationMember: $membership);
            $organization->addMember(member: $membership);
            $project->setOwner(owner: $organization);
            $this->em->persist($organization);
        }

        $proposal = (new Proposal())
            ->setTitle(title: 'GraphQL moderation permission')
            ->setSlug(slug: 'graphql-moderation-permission-' . bin2hex(string: random_bytes(length: 8)))
            ->setProposalForm(proposalForm: $form)
            ->setAuthor(author: $author)
            ->setRequiresPriorModeration(requiresPriorModeration: true)
        ;
        $this->em->persist($proposal);
        $this->em->flush();
        $this->browser->loginUser(user: $viewer, firewallContext: 'main');

        $data = $this->graphql(query: 'query($slug: String!) { proposalFromSlug(slug: $slug) { viewerCanChangeStatus } }', variables: [
            'slug' => $proposal->getSlug(),
        ]);

        self::assertSame(['viewerCanChangeStatus' => $allowed], $data['proposalFromSlug']);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function viewers(): iterable
    {
        yield 'administrator' => ['global_admin', true];

        yield 'super administrator' => ['super_admin', true];

        yield 'administrator, author email not confirmed' => ['admin_unconfirmed', false];

        yield 'project owner' => ['project_admin', true];

        yield 'organization administrator' => [OrganizationMemberRoleType::ADMIN, false];

        yield 'organization member' => [OrganizationMemberRoleType::USER, false];
    }
}
