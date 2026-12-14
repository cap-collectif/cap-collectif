<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation\Sms;

use Capco\AppBundle\Entity\ExternalServiceConfiguration;
use Capco\AppBundle\Entity\SmsCredit;
use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\Form\SmsCreditType;
use Capco\AppBundle\GraphQL\Mutation\Sms\AddSmsCreditMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Helper\TwilioClient;
use Capco\AppBundle\Repository\ExternalServiceConfigurationRepository;
use Capco\AppBundle\Repository\SmsCreditRepository;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Twilio\Rest\Api\V2010\AccountInstance;

class AddSmsCreditMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        EntityManagerInterface $em,
        SmsCreditRepository $smsCreditRepository,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        TwilioClient $twilioClient,
        SiteParameterResolver $siteParameterResolver,
        LoggerInterface $logger,
        ExternalServiceConfigurationRepository $externalServiceConfigurationRepository,
        Publisher $publisher
    ) {
        $this->beConstructedWith(
            $em,
            $smsCreditRepository,
            $globalIdResolver,
            $formFactory,
            $twilioClient,
            $siteParameterResolver,
            $logger,
            $externalServiceConfigurationRepository,
            $publisher
        );
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(AddSmsCreditMutation::class);
    }

    public function it_should_create_sms_credit_create_twilio_sub_account_and_call_on_initial_sms_credit(
        Arg $input,
        EntityManagerInterface $em,
        SmsCreditRepository $smsCreditRepository,
        Publisher $publisher,
        User $viewer,
        GlobalIdResolver $globalIdResolver,
        SmsOrder $smsOrder,
        FormFactoryInterface $formFactory,
        FormInterface $form,
        TwilioClient $twilioClient,
        SiteParameterResolver $siteParameterResolver,
        ExternalServiceConfigurationRepository $externalServiceConfigurationRepository
    ) {
        $smsOrderId = 'smsOrderId';
        $input
            ->offsetGet(offset: 'smsOrder')
            ->shouldBeCalledOnce()
            ->willReturn($smsOrderId)
        ;
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $globalIdResolver
            ->resolve(uuidOrGlobalId: $smsOrderId, userOrAnon: $viewer)
            ->shouldBeCalledOnce()
            ->willReturn($smsOrder)
        ;

        $values = [
            'amount' => 1000,
            'smsOrder' => $smsOrderId,
        ];
        $input
            ->getArrayCopy()
            ->shouldBeCalledOnce()
            ->willReturn($values)
        ;

        $smsCredit = new SmsCredit();
        $formFactory
            ->create(type: SmsCreditType::class, data: Argument::type(type: SmsCredit::class))
            ->willReturn($form)
            ->shouldBeCalledOnce()
        ;
        $form->submit(submittedData: $values, clearMissing: false)->shouldBeCalledOnce();
        $form
            ->isValid()
            ->shouldBeCalledOnce()
            ->willReturn(true)
        ;

        $smsOrder->setIsProcessed(isProcessed: true)->shouldBeCalledOnce();
        $em->persist($smsOrder)->shouldBeCalledOnce();
        $em->persist($smsCredit)->shouldBeCalledOnce();
        $em->flush()->shouldBeCalledOnce();

        $smsCreditRepository
            ->countAll()
            ->shouldBeCalledOnce()
            ->willReturn(0)
        ;
        $externalServiceConfigurationRepository->findTwilioConfig()->willReturn([]);

        $organizationName = 'organizationName';
        $siteParameterResolver
            ->getValue(key: 'global.site.organization_name')
            ->shouldBeCalledTimes(2)
            ->willReturn($organizationName)
        ;
        $subAccount = new class extends AccountInstance {
            public string $sid = 'XXXX';
            public string $authToken = 'XXXX';

            public function __construct() {}
        };

        $twilioClient
            ->createSubAccount(name: $organizationName)
            ->shouldBeCalledOnce()
            ->willReturn($subAccount)
        ;

        $response = [
            'statusCode' => 201,
            'data' => [
                'sid' => 'XXXX',
                'friendly_name' => $organizationName,
            ],
        ];

        $twilioClient
            ->createVerifyService(serviceName: $organizationName)
            ->shouldBeCalledOnce()
            ->willReturn($response)
        ;

        $em->persist(Argument::type(type: ExternalServiceConfiguration::class))->shouldBeCalled();
        $em->flush()->shouldBeCalled();

        $publisher
            ->publish(messageType: 'sms_credit.initial_credit', message: Argument::type(type: Message::class))
            ->shouldBeCalledOnce()
        ;

        $payload = $this->__invoke($input, $viewer);
        $payload->shouldHaveCount(1);
        $payload['smsCredit']->shouldHaveType(SmsCredit::class);
    }

    public function it_should_create_sms_credit_and_call_on_refill_sms_credit(
        Arg $input,
        EntityManagerInterface $em,
        SmsCreditRepository $smsCreditRepository,
        Publisher $publisher,
        User $viewer,
        GlobalIdResolver $globalIdResolver,
        SmsOrder $smsOrder,
        FormFactoryInterface $formFactory,
        FormInterface $form
    ) {
        $smsOrderId = 'smsOrderId';
        $input
            ->offsetGet(offset: 'smsOrder')
            ->shouldBeCalledOnce()
            ->willReturn($smsOrderId)
        ;
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $globalIdResolver
            ->resolve(uuidOrGlobalId: $smsOrderId, userOrAnon: $viewer)
            ->shouldBeCalledOnce()
            ->willReturn($smsOrder)
        ;

        $values = [
            'amount' => 1000,
            'smsOrder' => $smsOrderId,
        ];
        $input
            ->getArrayCopy()
            ->shouldBeCalledOnce()
            ->willReturn($values)
        ;
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $smsCredit = new SmsCredit();
        $formFactory
            ->create(type: SmsCreditType::class, data: Argument::type(type: SmsCredit::class))
            ->willReturn($form)
            ->shouldBeCalledOnce()
        ;
        $form->submit(submittedData: $values, clearMissing: false)->shouldBeCalledOnce();
        $form
            ->isValid()
            ->shouldBeCalledOnce()
            ->willReturn(true)
        ;

        $smsOrder->setIsProcessed(isProcessed: true)->shouldBeCalledOnce();
        $em->persist($smsOrder)->shouldBeCalledOnce();
        $em->persist($smsCredit)->shouldBeCalledOnce();
        $em->flush()->shouldBeCalledOnce();

        $smsCreditRepository
            ->countAll()
            ->shouldBeCalledOnce()
            ->willReturn(1)
        ;

        $publisher
            ->publish(messageType: 'sms_credit.refill_credit', message: Argument::type(type: Message::class))
            ->shouldBeCalledOnce()
        ;

        $payload = $this->__invoke($input, $viewer);
        $payload->shouldHaveCount(1);
        $payload['smsCredit']->shouldHaveType(SmsCredit::class);
    }

    public function it_should_return_sms_order_not_found_error_code(
        Arg $input,
        User $viewer,
        GlobalIdResolver $globalIdResolver
    ) {
        $smsOrderId = 'smsOrderId';
        $input
            ->offsetGet(offset: 'smsOrder')
            ->shouldBeCalledOnce()
            ->willReturn($smsOrderId)
        ;
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $globalIdResolver
            ->resolve(uuidOrGlobalId: $smsOrderId, userOrAnon: $viewer)
            ->shouldBeCalledOnce()
            ->willReturn(null)
        ;

        $payload = $this->__invoke($input, $viewer);
        $payload->shouldHaveCount(1);
        $payload['errorCode']->shouldBe(AddSmsCreditMutation::SMS_ORDER_NOT_FOUND);
    }

    public function it_should_return_sms_order_already_processed_error_code(
        Arg $input,
        User $viewer,
        GlobalIdResolver $globalIdResolver,
        SmsOrder $smsOrder,
        FormFactoryInterface $formFactory,
        FormInterface $form
    ) {
        $smsOrderId = 'smsOrderId';
        $input
            ->offsetGet(offset: 'smsOrder')
            ->shouldBeCalledOnce()
            ->willReturn($smsOrderId)
        ;
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $globalIdResolver
            ->resolve(uuidOrGlobalId: $smsOrderId, userOrAnon: $viewer)
            ->shouldBeCalledOnce()
            ->willReturn($smsOrder)
        ;

        $values = [
            'amount' => 1000,
            'smsOrder' => $smsOrderId,
        ];
        $input
            ->getArrayCopy()
            ->shouldBeCalledOnce()
            ->willReturn($values)
        ;
        $this->getMockedGraphQLArgumentFormatted(argument: $input);
        $formFactory
            ->create(type: SmsCreditType::class, data: Argument::type(type: SmsCredit::class))
            ->willReturn($form)
            ->shouldBeCalledOnce()
        ;
        $form->submit(submittedData: $values, clearMissing: false)->shouldBeCalledOnce();
        $form
            ->isValid()
            ->shouldBeCalledOnce()
            ->willReturn(false)
        ;

        $formError = new FormError(message: '', messageTemplate: 'This value is already used.');
        $formErrorIterator = new FormErrorIterator(form: $form->getWrappedObject(), errors: [$formError]);
        $form
            ->getErrors(deep: true, flatten: true)
            ->shouldBeCalledOnce()
            ->willReturn($formErrorIterator)
        ;

        $payload = $this->__invoke($input, $viewer);
        $payload->shouldHaveCount(1);
        $payload['errorCode']->shouldBe(AddSmsCreditMutation::ORDER_ALREADY_PROCESSED);
    }
}
