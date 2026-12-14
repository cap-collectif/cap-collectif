<?php

namespace spec\Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Error\UserError;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;

class SettableOwnerResolverSpec extends ObjectBehavior
{
    public function let(GlobalIdResolver $resolver)
    {
        $this->beConstructedWith($resolver);
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(SettableOwnerResolver::class);
    }

    public function it_should_return_viewer_if_no_id(GlobalIdResolver $resolver, User $viewer)
    {
        $resolver->resolve(uuidOrGlobalId: Argument::any(), userOrAnon: Argument::any())->shouldNotBeCalled();
        $this->__invoke(null, $viewer)->shouldReturn($viewer);
    }

    public function it_should_return_error_if_wrong_id(GlobalIdResolver $resolver, User $viewer)
    {
        $wrongId = 'wrongId';
        $resolver
            ->resolve(uuidOrGlobalId: $wrongId, userOrAnon: $viewer)
            ->shouldBeCalled()
            ->willReturn(null)
        ;
        $this->shouldThrow(new UserError(message: SettableOwnerResolver::OWNER_NOT_FOUND))->during(
            method: '__invoke',
            arguments: [$wrongId, $viewer]
        );
    }

    public function it_should_return_error_if_id_of_something_not_owner(
        GlobalIdResolver $resolver,
        Project $project,
        User $viewer
    ) {
        $projectId = 'projectId';
        $resolver
            ->resolve(uuidOrGlobalId: $projectId, userOrAnon: $viewer)
            ->shouldBeCalled()
            ->willReturn($project)
        ;
        $this->shouldThrow(new UserError(message: SettableOwnerResolver::OWNER_NOT_FOUND))->during(
            method: '__invoke',
            arguments: [$projectId, $viewer]
        );
    }

    public function it_should_return_error_if_different_user(
        GlobalIdResolver $resolver,
        User $viewer,
        User $otherUser
    ) {
        $otherUserId = 'otherUserId';
        $resolver
            ->resolve(uuidOrGlobalId: $otherUserId, userOrAnon: $viewer)
            ->shouldBeCalled()
            ->willReturn($otherUser)
        ;
        $viewer
            ->isAdmin()
            ->shouldBeCalled()
            ->willReturn(false)
        ;
        $this->shouldThrow(new UserError(message: SettableOwnerResolver::OWNER_NOT_FOUND))->during(
            method: '__invoke',
            arguments: [$otherUserId, $viewer]
        );
    }

    public function it_should_return_viewer_if_own_id(GlobalIdResolver $resolver, User $viewer)
    {
        $viewerId = 'viewerId';
        $resolver
            ->resolve(uuidOrGlobalId: $viewerId, userOrAnon: $viewer)
            ->shouldBeCalled()
            ->willReturn($viewer)
        ;
        $viewer
            ->isAdmin()
            ->shouldBeCalled()
            ->willReturn(false)
        ;
        $this->__invoke($viewerId, $viewer)->shouldReturn($viewer);
    }

    public function it_should_return_other_user_if_admin(
        GlobalIdResolver $resolver,
        User $viewer,
        User $otherUser
    ) {
        $otherUserId = 'otherUserId';
        $resolver
            ->resolve(uuidOrGlobalId: $otherUserId, userOrAnon: $viewer)
            ->shouldBeCalled()
            ->willReturn($otherUser)
        ;
        $viewer
            ->isAdmin()
            ->shouldBeCalled()
            ->willReturn(true)
        ;
        $this->__invoke($otherUserId, $viewer)->shouldReturn($otherUser);
    }

    public function it_should_return_error_if_organization_not_member_of(
        GlobalIdResolver $resolver,
        User $viewer,
        Organization $organization
    ) {
        $organizationId = 'organizationId';
        $resolver
            ->resolve(uuidOrGlobalId: $organizationId, userOrAnon: $viewer)
            ->shouldBeCalled()
            ->willReturn($organization)
        ;
        $viewer
            ->isAdmin()
            ->shouldBeCalled()
            ->willReturn(false)
        ;
        $organization
            ->getMembership(user: $viewer)
            ->shouldBeCalled()
            ->willReturn(null)
        ;
        $this->shouldThrow(new UserError(message: SettableOwnerResolver::OWNER_NOT_FOUND))->during(
            method: '__invoke',
            arguments: [$organizationId, $viewer]
        );
    }

    public function it_should_return_organzation_if_member(
        GlobalIdResolver $resolver,
        User $viewer,
        Organization $organization,
        OrganizationMember $memberShip
    ) {
        $organizationId = 'organizationId';
        $resolver
            ->resolve(uuidOrGlobalId: $organizationId, userOrAnon: $viewer)
            ->shouldBeCalled()
            ->willReturn($organization)
        ;
        $viewer
            ->isAdmin()
            ->shouldBeCalled()
            ->willReturn(false)
        ;
        $organization->getMembership(user: $viewer)->willReturn($memberShip);
        $this->__invoke($organizationId, $viewer)->shouldReturn($organization);
    }

    public function it_should_return_organization_if_admin(
        GlobalIdResolver $resolver,
        User $viewer,
        Organization $organization
    ) {
        $organizationId = 'organizationId';
        $resolver
            ->resolve(uuidOrGlobalId: $organizationId, userOrAnon: $viewer)
            ->shouldBeCalled()
            ->willReturn($organization)
        ;
        $viewer
            ->isAdmin()
            ->shouldBeCalled()
            ->willReturn(true)
        ;
        $this->__invoke($organizationId, $viewer)->shouldReturn($organization);
    }
}
