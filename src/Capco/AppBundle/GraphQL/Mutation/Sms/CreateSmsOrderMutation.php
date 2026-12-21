<?php

namespace Capco\AppBundle\GraphQL\Mutation\Sms;

use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SmsOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class CreateSmsOrderMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SmsOrderRepository $smsOrderRepository,
        private readonly Publisher $publisher
    ) {}

    /**
     * @return array<string, SmsOrder>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $smsOrdersCount = $this->smsOrderRepository->countAll();

        $amount = $input->offsetGet(offset: 'amount');
        $smsOrder = new SmsOrder();
        $smsOrder->setAmount(amount: $amount);

        $this->em->persist($smsOrder);
        $this->em->flush();

        $messageType = $smsOrdersCount > 0 ? 'sms_credit.refill_order' : 'sms_credit.initial_order';

        $this->publisher->publish(
            messageType: $messageType,
            message: new Message(
                body: json_encode(value: [
                    'smsOrderId' => $smsOrder->getId(),
                ])
            )
        );

        return ['smsOrder' => $smsOrder];
    }
}
