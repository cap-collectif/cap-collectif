<?php

declare(strict_types=1);

namespace Capco\Tests\Security;

use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Entity\UserGroup;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\UserBundle\Entity\User;

/** @internal */
final class ProposalVisibilityTest extends AuthorizationTestCase
{
    public function testDraftAccessFollowsMembershipInTheOrganizationThatOwnsTheProject(): void
    {
        $projectOrganization = new Organization();
        $authorOrganization = new Organization();
        $project = (new Project())->setOwner(owner: $projectOrganization);
        $author = new User();
        $otherMember = new User();
        $projectMember = new User();
        (new OrganizationMember())->setOrganization(organization: $authorOrganization)->setUser(user: $author);
        (new OrganizationMember())->setOrganization(organization: $authorOrganization)->setUser(user: $otherMember);
        (new OrganizationMember())->setOrganization(organization: $authorOrganization)->setUser(user: $projectMember);
        (new OrganizationMember())->setOrganization(organization: $projectOrganization)->setUser(user: $projectMember);

        $proposal = (new Proposal())->setAuthor(author: $author)->setDraft(draft: true);
        $this->attachProposalToProject(proposal: $proposal, project: $project);

        self::assertFalse($proposal->viewerCanSee(viewer: $otherMember));
        self::assertTrue($proposal->viewerCanSee(viewer: $projectMember));
        self::assertTrue($proposal->viewerCanSee(viewer: $author));
    }

    public function testSelectedPrivateDraftIsVisibleToItsAuthorAndAssignedAnalyst(): void
    {
        $owner = new User();
        $author = new User();
        $analyst = new User();
        $project = (new Project())->setOwner(owner: $owner);
        $proposal = (new Proposal())
            ->setAuthor(author: $author)
            ->setDraft(draft: true)
            ->setPublishedAt(publishedAt: new \DateTime(datetime: '2026-01-01'))
            ->addAnalyst(analyst: $analyst)
            ->addSelection(selection: (new Selection())->setSelectionStep(selectionStep: new SelectionStep()))
        ;
        $this->attachProposalToProject(proposal: $proposal, project: $project);
        $step = $proposal->getStep();
        self::assertNotNull($step);
        $step->setPrivate(private: true);

        self::assertFalse($proposal->viewerCanSee(viewer: new User()));
        self::assertFalse($proposal->viewerCanSee());
        self::assertTrue($proposal->viewerCanSee(viewer: $author));
        self::assertTrue($proposal->viewerCanSee(viewer: $analyst));
        self::assertTrue($proposal->viewerCanSee(viewer: $owner));
    }

    public function testAssignedAnalystKeepsReadAccessWhenPrivateProposalIsSelected(): void
    {
        $analyst = new User();
        $project = (new Project())->setOwner(owner: new Organization());
        $proposal = (new Proposal())
            ->setAuthor(author: new User())
            ->setPublishedAt(publishedAt: new \DateTime(datetime: '2026-01-01'))
            ->addAnalyst(analyst: $analyst)
        ;
        $this->attachProposalToProject(proposal: $proposal, project: $project);
        $project->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_ADMIN);
        $step = $proposal->getStep();
        self::assertNotNull($step);
        $step->setPrivate(private: true);

        self::assertTrue($proposal->viewerCanSee(viewer: $analyst));

        $proposal->addSelection(selection: (new Selection())->setSelectionStep(selectionStep: new SelectionStep()));

        self::assertTrue($proposal->viewerCanSee(viewer: $analyst));
        self::assertFalse($proposal->viewerCanSee(viewer: new User()));

        $proposal->setDeletedAt(deletedAt: new \DateTime(datetime: '2026-01-02'));

        self::assertFalse($proposal->viewerCanSee(viewer: $analyst));
    }

    public function testPublishedProposalKeepsItsVisibilityRulesForOrganizationMembers(): void
    {
        $authorOrganization = (new Organization())->setId(id: 'author-organization');
        $otherOrganization = (new Organization())->setId(id: 'other-organization');
        $author = new User();
        $authorOrganizationMember = new User();
        $otherMember = new User();
        (new OrganizationMember())->setOrganization(organization: $authorOrganization)->setUser(user: $author);
        (new OrganizationMember())->setOrganization(organization: $authorOrganization)->setUser(user: $authorOrganizationMember);
        (new OrganizationMember())->setOrganization(organization: $otherOrganization)->setUser(user: $otherMember);

        $projectOwner = new User();
        $project = (new Project())->setOwner(owner: $projectOwner);
        $proposal = (new Proposal())
            ->setAuthor(author: $author)
            ->setPublishedAt(publishedAt: new \DateTime(datetime: '2026-01-01'))
        ;
        $this->attachProposalToProject(proposal: $proposal, project: $project);
        $step = $proposal->getStep();
        self::assertNotNull($step);

        self::assertTrue($proposal->viewerCanSee(viewer: $otherMember));

        $step->setPrivate(private: true);
        self::assertFalse($proposal->viewerCanSee(viewer: $otherMember));
        self::assertTrue($proposal->viewerCanSee(viewer: $authorOrganizationMember));

        $proposal->setDraft(draft: true);
        self::assertFalse($proposal->viewerCanSee(viewer: $authorOrganizationMember));
        self::assertTrue($proposal->viewerCanSee(viewer: $author));

        $proposal->setDraft(draft: false);
        $proposal->setDeletedAt(deletedAt: new \DateTime(datetime: '2026-01-02'));
        self::assertFalse($proposal->viewerCanSee(viewer: $otherMember));
        self::assertFalse($proposal->viewerCanSee(viewer: $authorOrganizationMember));
        self::assertTrue($proposal->viewerCanSee(viewer: $projectOwner));
    }

    public function testAuthorsOrganizationCanReadPrivatePublishedProposalOnlyWithProjectAccess(): void
    {
        $authorOrganization = (new Organization())->setId(id: 'author-organization');
        $projectOrganization = (new Organization())->setId(id: 'project-organization');
        $author = new User();
        $colleague = new User();
        (new OrganizationMember())->setOrganization(organization: $authorOrganization)->setUser(user: $author);
        (new OrganizationMember())->setOrganization(organization: $authorOrganization)->setUser(user: $colleague);

        $project = (new Project())->setOwner(owner: $projectOrganization);
        $proposal = (new Proposal())
            ->setAuthor(author: $author)
            ->setPublishedAt(publishedAt: new \DateTime(datetime: '2026-01-01'))
        ;
        $this->attachProposalToProject(proposal: $proposal, project: $project);
        $step = $proposal->getStep();
        self::assertNotNull($step);
        $step->setPrivate(private: true);
        $group = new Group();
        $project->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_CUSTOM)->addAccessToUserGroup(group: $group);

        self::assertFalse($proposal->viewerCanSee(viewer: $colleague));

        $colleague->addUserGroup(userGroup: (new UserGroup())->setUser(user: $colleague)->setGroup(group: $group));

        self::assertTrue($proposal->viewerCanSee(viewer: $colleague));
    }
}
