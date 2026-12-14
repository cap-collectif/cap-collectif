<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Form\DebateOpinionType;
use Capco\AppBundle\GraphQL\Mutation\Debate\UpdateDebateOpinionMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateDebateOpinionMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory,
        LoggerInterface $logger,
        GlobalIdResolver $globalIdResolver,
        AuthorizationCheckerInterface $authorizationChecker
    ) {
        $this->beConstructedWith(
            $em,
            $formFactory,
            $logger,
            $globalIdResolver,
            $authorizationChecker
        );
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(UpdateDebateOpinionMutation::class);
    }

    public function it_update_an_opinion(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        Arg $input,
        Form $form,
        DebateOpinion $debateOpinion
    ) {
        $id = '123';
        $input->offsetGet(offset: 'debateOpinionId')->willReturn($id);
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: null)->willReturn($debateOpinion);

        $values = [
            'debateOpinionId' => $id,
            'title' => 'Opinion Title',
            'body' => 'Opinion Body',
            'author' => '123456',
        ];

        $rawInput['input'] = $values;

        $this->getMockedGraphQLArgumentFormatted(argument: $input, rawInput: $rawInput, values: $values);

        $form
            ->submit(
                submittedData: [
                    'title' => 'Opinion Title',
                    'body' => 'Opinion Body',
                    'author' => '123456',
                ],
                clearMissing: false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);

        $formFactory->create(type: DebateOpinionType::class, data: $debateOpinion)->willReturn($form);
        $input->getArrayCopy()->willReturn($values);

        $em->flush()->shouldBeCalled();

        $payload = $this->__invoke($input);
        $payload->shouldHaveCount(2);
        $payload['errorCode']->shouldBe(null);
        $payload['debateOpinion']->shouldBe($debateOpinion);
    }

    public function it_errors_on_invalid_id(GlobalIdResolver $globalIdResolver, Arg $input)
    {
        $id = '123';
        $input->offsetGet(offset: 'debateOpinionId')->willReturn($id);
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: null)->willReturn(null);

        $payload = $this->__invoke($input);
        $payload->shouldHaveCount(2);
        $payload['errorCode']->shouldBe('UNKNOWN_DEBATE_OPINION');
        $payload['debateOpinion']->shouldBe(null);
    }

    public function it_errors_on_invalid_form(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        Arg $input,
        Form $form,
        LoggerInterface $logger,
        DebateOpinion $debateOpinion
    ) {
        $id = '123';
        $input->offsetGet(offset: 'debateOpinionId')->willReturn($id);
        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: null)->willReturn($debateOpinion);

        $values = [
            'title' => 'Opinion Title',
            'body' => 'Opinion Body',
            'author' => '123456',
        ];

        $rawInput['input'] = $values;

        $this->getMockedGraphQLArgumentFormatted(argument: $input, rawInput: $rawInput, values: $values);

        $input->getArrayCopy()->willReturn($values);

        $form->submit(submittedData: $values, clearMissing: false)->willReturn(null);
        $form->isValid()->willReturn(false);
        $form->getErrors()->willReturn([]);
        $form->all()->willReturn([]);
        $logger
            ->error(message: 'Invalid `DebateOpinionType` form data.', context: ['errors' => []])
            ->shouldBeCalled()
        ;
        $formFactory->create(type: DebateOpinionType::class, data: $debateOpinion)->willReturn($form);

        $payload = $this->__invoke($input);
        $payload->shouldHaveCount(2);
        $payload['errorCode']->shouldBe('INVALID_FORM');
        $payload['debateOpinion']->shouldBe(null);
    }
}
