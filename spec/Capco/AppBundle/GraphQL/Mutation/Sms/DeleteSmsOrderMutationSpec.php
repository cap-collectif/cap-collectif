<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation\Sms;

use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\GraphQL\Mutation\Sms\DeleteSmsOrderMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;

class DeleteSmsOrderMutationSpec extends ObjectBehavior
{
    public function let(EntityManagerInterface $em, GlobalIdResolver $globalIdResolver)
    {
        $this->beConstructedWith($em, $globalIdResolver);
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(DeleteSmsOrderMutation::class);
    }

    public function it_should_delete_sms_order(
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $em,
        User $viewer,
        SmsOrder $smsOrder
    ) {
        $input = new Arg();
        $id = 'abc';
        $input->offsetSet(offset: 'id', value: $id);
        $globalIdResolver
            ->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)
            ->shouldBeCalledOnce()
            ->willReturn($smsOrder)
        ;

        $em->remove($smsOrder)->shouldBeCalledOnce();
        $em->flush()->shouldBeCalledOnce();
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $this->__invoke($input, $viewer)->shouldReturn(['errorCode' => null, 'deletedSmsOrderId' => $id]);
    }

    public function it_should_return_not_found_error_code(
        GlobalIdResolver $globalIdResolver,
        User $viewer
    ) {
        $input = new Arg();
        $id = 'abc';
        $input->offsetSet(offset: 'id', value: $id);
        $globalIdResolver
            ->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)
            ->shouldBeCalledOnce()
            ->willReturn(null)
        ;
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $this->__invoke($input, $viewer)->shouldReturn([
            'errorCode' => DeleteSmsOrderMutation::SMS_ORDER_NOT_FOUND,
            'deletedSmsOrderId' => $id,
        ]);
    }
}
