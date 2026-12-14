<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArgumentVote;
use Capco\AppBundle\GraphQL\Mutation\Debate\AddDebateArgumentVoteMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\Debate\DebateAnonymousArgumentVoteRepository;
use Capco\AppBundle\Repository\Debate\DebateArgumentVoteRepository;
use Capco\AppBundle\Security\DebateArgumentVoter;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AddDebateArgumentVoteMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        DebateArgumentVoteRepository $repository,
        DebateAnonymousArgumentVoteRepository $anonymousRepository,
        EntityManagerInterface $em,
        AuthorizationCheckerInterface $authorizationChecker,
        GlobalIdResolver $globalIdResolver,
        Indexer $indexer
    ) {
        $this->beConstructedWith(
            $em,
            $globalIdResolver,
            $authorizationChecker,
            $repository,
            $anonymousRepository,
            $indexer
        );
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(AddDebateArgumentVoteMutation::class);
    }

    public function it_upvotes(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        AuthorizationCheckerInterface $authorizationChecker,
        Indexer $indexer,
        Arg $input,
        DebateArgument $debateArgument,
        User $viewer
    ) {
        $id = 'debateArgumentId';
        $input->offsetGet(offset: 'debateArgumentId')->willReturn($id);

        $this->getMockedGraphQLArgumentFormatted(argument: $input);

        $input
            ->offsetGet(offset: 'widgetOriginURI')
            ->shouldBeCalled()
            ->willReturn(null)
        ;
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($debateArgument);
        $debateArgument->setVotes(votes: new ArrayCollection());
        $debateArgument->isPublished()->willReturn(true);

        $authorizationChecker
            ->isGranted(DebateArgumentVoter::PARTICIPATE, $debateArgument)
            ->willReturn(true)
        ;

        $debateArgument->addVote(vote: Argument::type(type: DebateArgumentVote::class))->shouldBeCalled();
        $em->persist(Argument::type(type: DebateArgumentVote::class))->shouldBeCalled();
        $em->flush()->shouldBeCalled();
        $indexer->index(entityFQN: DebateArgumentVote::class, identifier: Argument::any())->shouldBeCalled();
        $indexer->finishBulk()->shouldBeCalled();

        $payload = $this->__invoke($input, $viewer);
        $payload->shouldHaveCount(3);
        $payload['errorCode']->shouldBe(null);
        $payload['debateArgument']->shouldBe($debateArgument);
        $payload['debateArgumentVote']->getAuthor()->shouldBe($viewer);
        $payload['debateArgumentVote']->getDebateArgument()->shouldBe($debateArgument);
    }

    public function it_fails_on_invalid_id(
        GlobalIdResolver $globalIdResolver,
        Arg $input,
        User $viewer
    ) {
        $id = 'wrongId';

        $this->getMockedGraphQLArgumentFormatted(argument: $input);

        $input->offsetGet(offset: 'debateArgumentId')->willReturn($id);
        $input->offsetGet(offset: 'widgetOriginURI')->willReturn(null);
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn(null);

        $this->__invoke($input, $viewer)->shouldBe([
            'errorCode' => 'UNKNOWN_DEBATE_ARGUMENT',
            'debateArgument' => null,
            'debateArgumentVote' => null,
        ]);
    }

    public function it_fails_on_closed_debate(
        GlobalIdResolver $globalIdResolver,
        AuthorizationCheckerInterface $authorizationChecker,
        Arg $input,
        DebateArgument $debateArgument,
        User $viewer
    ) {
        $id = 'debateArgumentId';

        $this->getMockedGraphQLArgumentFormatted(argument: $input);

        $input->offsetGet(offset: 'debateArgumentId')->willReturn($id);
        $input->offsetGet(offset: 'widgetOriginURI')->willReturn(null);
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($debateArgument);
        $debateArgument->isPublished()->willReturn(true);

        $authorizationChecker
            ->isGranted(DebateArgumentVoter::PARTICIPATE, $debateArgument)
            ->willReturn(false)
        ;

        $this->__invoke($input, $viewer)->shouldBe([
            'errorCode' => 'CLOSED_DEBATE',
            'debateArgument' => null,
            'debateArgumentVote' => null,
        ]);
    }
}
