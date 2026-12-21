<?php

namespace Capco\AppBundle\GraphQL\Mutation\Sms;

use Capco\AppBundle\Entity\ExternalServiceConfiguration;
use Capco\AppBundle\Entity\SmsCredit;
use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\Form\SmsCreditType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\TwilioClient;
use Capco\AppBundle\Repository\ExternalServiceConfigurationRepository;
use Capco\AppBundle\Repository\SmsCreditRepository;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Twilio\Exceptions\TwilioException;

class AddSmsCreditMutation implements MutationInterface
{
    use MutationTrait;

    final public const ORDER_ALREADY_PROCESSED = 'ORDER_ALREADY_PROCESSED';
    final public const SMS_ORDER_NOT_FOUND = 'SMS_ORDER_NOT_FOUND';
    final public const TWILIO_API_ERROR = 'TWILIO_API_ERROR';
    private const VERIFY_SERVICE_NAME_MAX_LENGTH = 30;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SmsCreditRepository $smsCreditRepository,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly FormFactoryInterface $formFactory,
        private readonly TwilioClient $twilioClient,
        private readonly SiteParameterResolver $siteParameterResolver,
        private readonly LoggerInterface $logger,
        private readonly ExternalServiceConfigurationRepository $externalServiceConfigurationRepository,
        private readonly Publisher $publisher
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $smsOrderId = $input->offsetGet(offset: 'smsOrder');

        /** * @var SmsOrder $smsOrder  */
        $smsOrder = $this->globalIdResolver->resolve(uuidOrGlobalId: $smsOrderId, userOrAnon: $viewer);

        if (!$smsOrder) {
            return ['errorCode' => self::SMS_ORDER_NOT_FOUND];
        }

        $values = $input->getArrayCopy();

        $smsCredit = new SmsCredit();
        $form = $this->formFactory->create(type: SmsCreditType::class, data: $smsCredit);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            $errors = $form->getErrors(deep: true, flatten: true);
            foreach ($errors as $error) {
                if ('This value is already used.' === $error->getMessageTemplate()) {
                    return ['errorCode' => self::ORDER_ALREADY_PROCESSED];
                }
            }
        }

        $smsCreditsCount = $this->smsCreditRepository->countAll();

        $smsOrder->setIsProcessed(true);
        $this->em->persist($smsOrder);
        $this->em->persist($smsCredit);
        $this->em->flush();

        if ($smsCreditsCount > 0) {
            $this->publisher->publish(
                messageType: 'sms_credit.refill_credit',
                message: new Message(
                    body: json_encode(value: [
                        'smsCreditId' => $smsCredit->getId(),
                    ])
                )
            );

            return ['smsCredit' => $smsCredit];
        }
        $twilioConfig = $this->externalServiceConfigurationRepository->findTwilioConfig();
        if (!$twilioConfig) {
            $subAccountErrorCode = $this->createTwilioSubAccount();
            $verifyServiceErrorCode = $this->createTwilioVerifyServiceName();
            if ($subAccountErrorCode || $verifyServiceErrorCode) {
                return ['errorCode' => self::TWILIO_API_ERROR];
            }
        }
        $this->publisher->publish(
            messageType: 'sms_credit.initial_credit',
            message: new Message(
                body: json_encode(value: [
                    'smsCreditId' => $smsCredit->getId(),
                ])
            )
        );

        return ['smsCredit' => $smsCredit];
    }

    private function createTwilioSubAccount(): ?string
    {
        try {
            $organizationName = $this->siteParameterResolver->getValue(
                key: 'global.site.organization_name'
            );
            $subAccount = $this->twilioClient->createSubAccount(name: $organizationName);
            $this->persistExternalServiceConfiguration(type: 'twilio_subaccount_sid', value: $subAccount->sid);
            $this->persistExternalServiceConfiguration(
                type: 'twilio_subaccount_auth_token',
                value: $subAccount->authToken
            );
            $this->em->flush();

            return null;
        } catch (TwilioException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            return self::TWILIO_API_ERROR;
        }
    }

    private function createTwilioVerifyServiceName(): ?string
    {
        $organizationName = $this->siteParameterResolver->getValue(key: 'global.site.organization_name');
        $organizationName = substr(string: (string) $organizationName, offset: 0, length: self::VERIFY_SERVICE_NAME_MAX_LENGTH);

        $response = $this->twilioClient->createVerifyService(serviceName: $organizationName);
        $statusCode = $response['statusCode'];

        if (201 !== $statusCode) {
            $this->logger->error(message: __METHOD__ . ' : ' . $response['data']['message']);

            return self::TWILIO_API_ERROR;
        }

        $service = $response['data'];
        $this->persistExternalServiceConfiguration(type: 'twilio_verify_service_sid', value: $service['sid']);
        $this->persistExternalServiceConfiguration(
            type: 'twilio_verify_service_name',
            value: $service['friendly_name']
        );
        $this->em->flush();

        return null;
    }

    private function persistExternalServiceConfiguration(string $type, string $value): void
    {
        $config = new ExternalServiceConfiguration();
        $config->setType(type: $type);
        $config->setValue(value: $value);
        $this->em->persist($config);
    }
}
