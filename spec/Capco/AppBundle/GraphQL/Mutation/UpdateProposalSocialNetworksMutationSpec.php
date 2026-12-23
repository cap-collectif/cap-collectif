<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalSocialNetworks;
use Capco\AppBundle\GraphQL\Mutation\UpdateProposalSocialNetworksMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;
use Psr\Log\LoggerInterface;

class UpdateProposalSocialNetworksMutationSpec extends ObjectBehavior
{
    public function let(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        LoggerInterface $logger
    ) {
        $this->beConstructedWith($em, $globalIdResolver, $logger);
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(UpdateProposalSocialNetworksMutation::class);
    }

    public function it_returns_userError_if_not_found(
        GlobalIdResolver $globalIdResolver,
        User $viewer
    ) {
        $arguments = new Arg();
        $arguments->offsetSet(offset: 'proposalId', value: '123456');
        $globalIdResolver->resolve(uuidOrGlobalId: '123456', userOrAnon: $viewer)->willReturn(null);
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);

        $this->__invoke($arguments, $viewer)->shouldBe([
            'errorCode' => 'PROPOSAL_NOT_FOUND',
        ]);
    }

    public function it_returns_userError_if_not_sociable(
        GlobalIdResolver $globalIdResolver,
        User $viewer,
        Proposal $proposal,
        ProposalForm $proposalForm
    ) {
        $arguments = new Arg();
        $proposalForm->isUsingAnySocialNetworks()->willReturn(false);
        $arguments->offsetSet(offset: 'proposalId', value: '123456');
        $globalIdResolver->resolve(uuidOrGlobalId: '123456', userOrAnon: $viewer)->willReturn($proposal);
        $proposal->getProposalForm()->willReturn($proposalForm);
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);

        $this->__invoke($arguments, $viewer)->shouldBe([
            'errorCode' => 'PROPOSAL_DOESNT_ALLOW_SOCIAL_NETWORKS',
        ]);
    }

    public function it_returns_userError_if_viewer_is_not_author(
        GlobalIdResolver $globalIdResolver,
        User $viewer,
        User $author,
        Proposal $proposal,
        ProposalForm $proposalForm
    ) {
        $arguments = new Arg();
        $proposalForm->isUsingAnySocialNetworks()->willReturn(true);
        $arguments->offsetSet(offset: 'proposalId', value: '123456');
        $globalIdResolver->resolve(uuidOrGlobalId: '123456', userOrAnon: $viewer)->willReturn($proposal);
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getAuthor()->willReturn($author);
        $proposal->isUserAuthor(user: $viewer)->willReturn(false);
        $viewer->isAdmin()->willReturn(false);
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);

        $this->__invoke($arguments, $viewer)->shouldBe([
            'errorCode' => 'ACCESS_DENIED',
        ]);
    }

    public function it_works(
        GlobalIdResolver $globalIdResolver,
        User $viewer,
        Proposal $proposal,
        ProposalForm $proposalForm,
        ProposalSocialNetworks $proposalSocialNetworks
    ) {
        $arguments = new Arg();
        $proposalForm->isUsingAnySocialNetworks()->willReturn(true);
        $proposalForm->isUsingFacebook()->willReturn(true);
        $proposalForm->isUsingWebPage()->willReturn(false);
        $proposalForm->isUsingInstagram()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(false);
        $proposalForm->isUsingYoutube()->willReturn(false);
        $proposalForm->isUsingLinkedIn()->willReturn(false);
        $arguments->offsetSet(offset: 'proposalId', value: '123456');
        $globalIdResolver->resolve(uuidOrGlobalId: '123456', userOrAnon: $viewer)->willReturn($proposal);
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getAuthor()->willReturn($viewer);
        $proposal->isUserAuthor(user: $viewer)->willReturn(true);
        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);
        $proposal->setProposalSocialNetworks(proposalSocialNetworks: $proposalSocialNetworks->getWrappedObject())->shouldBeCalled();
        $viewer->isAdmin()->willReturn(false);
        $arguments->exchangeArray(array: array_replace($arguments->getArrayCopy(), ['proposalId' => '123456', 'facebookUrl' => 'https://facebook.com/user']));
        $proposalSocialNetworks->setFacebookUrl(facebookUrl: 'https://facebook.com/user')->shouldBeCalled();
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);

        $this->__invoke($arguments, $viewer)->shouldBe(['proposal' => $proposal, 'errorCode' => null]);
    }
}
