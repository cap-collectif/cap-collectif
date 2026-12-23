<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\GraphQL\Mutation\Organization\LeaveOrganizationMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\Organization\OrganizationMemberRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;

class LeaveOrganizationMutationSpec extends ObjectBehavior
{
    public function let(
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $entityManager,
        OrganizationMemberRepository $repository
    ) {
        $this->beConstructedWith($globalIdResolver, $entityManager, $repository);
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(LeaveOrganizationMutation::class);
    }

    public function it_return_an_error(
        User $viewer,
        EntityManagerInterface $entityManager,
        GlobalIdResolver $globalIdResolver
    ) {
        $input = new Arg();
        $input->offsetSet(offset: 'organizationId', value: 'organizationNotFound');
        $globalIdResolver->resolve(uuidOrGlobalId: 'organizationNotFound', userOrAnon: $viewer)->willReturn(null);

        $entityManager->flush()->shouldNotBeCalled();
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $this->__invoke($input, $viewer)->shouldBe([
            'errorCode' => LeaveOrganizationMutation::ORGANIZATION_NOT_FOUND,
        ]);
    }

    public function it_leave_organization(
        User $viewer,
        EntityManagerInterface $entityManager,
        GlobalIdResolver $globalIdResolver,
        Organization $organization,
        OrganizationMember $organizationMember1,
        OrganizationMember $organizationMember2,
        Organization $organization2,
        OrganizationMemberRepository $repository
    ) {
        $input = new Arg();
        $organization->getId()->willReturn('organization1');
        $input->offsetSet(offset: 'organizationId', value: 'organization1');
        $globalIdResolver->resolve(uuidOrGlobalId: 'organization1', userOrAnon: $viewer)->willReturn($organization);

        $organization2->getId()->willReturn('organization2');
        $organizationMember1->getOrganization()->willReturn($organization);
        $organizationMember2->getOrganization()->willReturn($organization2);
        $repository
            ->findOneBy(criteria: ['user' => $viewer, 'organization' => $organization])
            ->willReturn($organizationMember1)
        ;
        $viewer
            ->getMemberOfOrganizations()
            ->willReturn(new ArrayCollection(elements: [$organizationMember1, $organizationMember2]))
        ;

        $viewer
            ->removeOrganization(organization: $organization)
            ->shouldBeCalled()
            ->willReturn([$organization2])
        ;
        $entityManager->remove($organizationMember1)->shouldBeCalled();
        $entityManager->flush()->shouldBeCalled();
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $this->__invoke($input, $viewer)->shouldBe([
            'errorCode' => null,
            'organizations' => [$organization2],
        ]);
    }
}
