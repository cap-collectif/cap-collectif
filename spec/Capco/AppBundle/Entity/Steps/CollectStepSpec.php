<?php

namespace spec\Capco\AppBundle\Entity\Steps;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\UserBundle\Entity\User;
use PhpSpec\ObjectBehavior;

class CollectStepSpec extends ObjectBehavior
{
    public function it_is_initializable()
    {
        $this->shouldHaveType(CollectStep::class);
    }

    public function it_resolver_cant_display_ballot(
        ProjectAbstractStep $projectAbstractStep,
        Project $project
    ) {
        $viewer = '.anon';
        $this->setSecretBallot(true);
        $this->setPublishedVoteDate(new \DateTime(datetime: '2050-03-01'));
        $this->canDisplayBallot()->shouldReturn(false);

        $projectAbstractStep->setStep(step: $this);
        $projectAbstractStep->setProject(project: $project);
        $projectAbstractStep->getProject()->willReturn($project);
        $this->setProjectAbstractStep($projectAbstractStep);
        $project->getOwner()->willReturn(null);

        $this->canResolverDisplayBallot($viewer)->shouldReturn(false);
    }

    public function it_resolver_can_display_ballot()
    {
        $viewer = '.anon';
        $this->setSecretBallot(true);
        $this->setPublishedVoteDate(new \DateTime(datetime: '2020-03-01'));
        $this->canDisplayBallot()->shouldReturn(true);

        $this->canResolverDisplayBallot($viewer)->shouldReturn(true);
    }

    public function it_can_display_ballot_for_admin(User $viewer)
    {
        $viewer->isAdmin()->willReturn(true);
        $this->setSecretBallot(true);
        $this->setPublishedVoteDate(new \DateTime(datetime: '2050-03-01'));
        $this->canDisplayBallot()->shouldReturn(false);

        $this->canResolverDisplayBallot($viewer)->shouldReturn(true);
    }

    public function it_can_display_ballot_for_organization(
        User $viewer,
        ProjectAbstractStep $projectAbstractStep,
        Project $project,
        Organization $organization
    ) {
        $viewer->isAdmin()->willReturn(false);
        $this->setSecretBallot(true);
        $this->setPublishedVoteDate(new \DateTime(datetime: '2050-03-01'));
        $this->canDisplayBallot()->shouldReturn(false);

        $projectAbstractStep->setStep(step: $this);
        $projectAbstractStep->setProject(project: $project);
        $projectAbstractStep->getProject()->willReturn($project);
        $this->setProjectAbstractStep($projectAbstractStep);
        $project->getOwner()->willReturn($organization);
        $viewer->isMemberOfOrganization(organization: $organization)->willReturn(true);

        $this->canResolverDisplayBallot($viewer)->shouldReturn(true);
    }

    public function it_can_not_display_ballot_if_viewer_is_null(
        User $viewer,
        ProjectAbstractStep $projectAbstractStep,
        Project $project,
        Organization $organization
    ) {
        $this->setSecretBallot(true);
        $this->setPublishedVoteDate(new \DateTime(datetime: '2050-03-01'));
        $this->canDisplayBallot()->shouldReturn(false);

        $this->canResolverDisplayBallot(null)->shouldReturn(false);
    }
}
