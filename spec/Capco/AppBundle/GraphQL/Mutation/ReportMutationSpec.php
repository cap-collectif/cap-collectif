<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\GraphQL\Mutation\ReportMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class ReportMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $em,
        Publisher $publisher
    ) {
        $this->beConstructedWith($globalIdResolver, $em, $publisher);
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(ReportMutation::class);
    }

    public function it_reports(
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $em,
        Publisher $publisher,
        Arg $input,
        DebateArgument $debateArgument,
        User $viewer
    ) {
        $id = 'debateArgumentId';

        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $input->offsetGet(offset: 'reportableId')->willReturn($id);
        $input->offsetGet(offset: 'body')->willReturn('nul');
        $input->offsetGet(offset: 'type')->willReturn(2);

        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($debateArgument);
        $debateArgument->getReports()->willReturn(new ArrayCollection());
        $debateArgument->addReport(report: Argument::type(type: Reporting::class))->willReturn($debateArgument);

        $em->persist(Argument::type(type: Reporting::class))->shouldBeCalled();
        $em->flush()->shouldBeCalled();
        $publisher
            ->publish(messageType: CapcoAppBundleMessagesTypes::REPORT, message: Argument::type(type: Message::class))
            ->shouldBeCalled()
        ;

        $payload = $this->__invoke($input, $viewer);
        $payload['report']->getReporter()->shouldBe($viewer);
        $payload['report']->getRelatedObject()->shouldBe($debateArgument);
    }

    public function it_fails_on_invalid_id(
        GlobalIdResolver $globalIdResolver,
        Arg $input,
        User $viewer
    ) {
        $id = 'wrongId';
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $input->offsetGet(offset: 'reportableId')->willReturn($id);
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn(null);

        $this->__invoke($input, $viewer)->shouldBe(['errorCode' => 'REPORTABLE_NOT_FOUND']);
    }

    public function it_fails_on_non_reportable_entity(
        GlobalIdResolver $globalIdResolver,
        Arg $input,
        User $viewer
    ) {
        $id = 'wrongId';
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $input->offsetGet(offset: 'reportableId')->willReturn($id);
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($viewer);

        $this->__invoke($input, $viewer)->shouldBe(['errorCode' => 'REPORTABLE_NOT_FOUND']);
    }

    public function it_fails_if_already_reported(
        GlobalIdResolver $globalIdResolver,
        Arg $input,
        DebateArgument $debateArgument,
        User $viewer,
        Reporting $report
    ) {
        $id = 'debateArgumentId';
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $input->offsetGet(offset: 'reportableId')->willReturn($id);
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($debateArgument);
        $debateArgument->getReports()->willReturn([$report]);
        $report->getReporter()->willReturn($viewer);

        $this->__invoke($input, $viewer)->shouldBe(['errorCode' => 'ALREADY_REPORTED']);
    }
}
