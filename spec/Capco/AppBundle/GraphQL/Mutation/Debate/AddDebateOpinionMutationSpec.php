<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Form\DebateOpinionType;
use Capco\AppBundle\GraphQL\Mutation\Debate\AddDebateOpinionMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AddDebateOpinionMutationSpec extends ObjectBehavior
{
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
        $this->shouldHaveType(AddDebateOpinionMutation::class);
    }

    public function it_persists_new_opinion(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        Form $form,
        Debate $debate
    ) {
        $input = new Arg();
        $debateId = '123';
        $input->offsetSet(offset: 'debateId', value: $debateId);
        $globalIdResolver->resolve(uuidOrGlobalId: $debateId, userOrAnon: null)->willReturn($debate);

        $values = [
            'debateId' => $debateId,
            'title' => 'Opinion Title',
            'body' => 'Opinion Body',
            'author' => '123456',
        ];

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

        $formFactory
            ->create(type: DebateOpinionType::class, data: Argument::type(type: DebateOpinion::class))
            ->willReturn($form)
        ;
        $input->exchangeArray(array: array_replace($input->getArrayCopy(), $values));

        $em->persist(Argument::type(type: DebateOpinion::class))->shouldBeCalled();
        $em->flush()->shouldBeCalled();
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $payload = $this->__invoke($input);
        $payload->shouldHaveCount(2);
        $payload['errorCode']->shouldBe(null);
        $payload['debateOpinion']->shouldHaveType(DebateOpinion::class);
    }

    public function it_errors_on_invalid_id(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        Form $form,
        Debate $debate
    ) {
        $input = new Arg();

        $debateId = '123';
        $input->offsetSet(offset: 'debateId', value: $debateId);
        $globalIdResolver->resolve(uuidOrGlobalId: $debateId, userOrAnon: null)->willReturn(null);
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $payload = $this->__invoke($input);
        $payload->shouldHaveCount(2);
        $payload['errorCode']->shouldBe('UNKNOWN_DEBATE');
        $payload['debateOpinion']->shouldBe(null);
    }

    public function it_errors_on_invalid_form(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        Form $form,
        LoggerInterface $logger,
        Debate $debate
    ) {
        $input = new Arg();
        $debateId = '123';
        $input->offsetSet(offset: 'debateId', value: $debateId);
        $globalIdResolver->resolve(uuidOrGlobalId: $debateId, userOrAnon: null)->willReturn($debate);

        $values = [
            'title' => 'Opinion Title',
            'body' => 'Opinion Body',
            'author' => '123456',
        ];
        $input->exchangeArray(array: array_replace($input->getArrayCopy(), $values));

        $form->submit(submittedData: $values, clearMissing: false)->willReturn(null);
        $form->isValid()->willReturn(false);
        $form->getErrors()->willReturn([]);
        $form->all()->willReturn([]);
        $logger
            ->error(message: 'Invalid `DebateOpinionType` form data.', context: ['errors' => []])
            ->shouldBeCalled()
        ;
        $formFactory
            ->create(type: DebateOpinionType::class, data: Argument::type(type: DebateOpinion::class))
            ->willReturn($form)
        ;
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $payload = $this->__invoke($input);
        $payload->shouldHaveCount(2);
        $payload['errorCode']->shouldBe('INVALID_FORM');
        $payload['debateOpinion']->shouldBe(null);
    }
}
