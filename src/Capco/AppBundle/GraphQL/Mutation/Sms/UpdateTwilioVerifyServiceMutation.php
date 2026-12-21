<?php

namespace Capco\AppBundle\GraphQL\Mutation\Sms;

use Capco\AppBundle\Entity\ExternalServiceConfiguration;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\TwilioClient;
use Capco\AppBundle\Repository\ExternalServiceConfigurationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UpdateTwilioVerifyServiceMutation implements MutationInterface
{
    use MutationTrait;

    final public const TWILIO_API_ERROR = 'TWILIO_API_ERROR';

    public function __construct(
        private readonly TwilioClient $twilioClient,
        private readonly EntityManagerInterface $em,
        private readonly ExternalServiceConfigurationRepository $externalServiceConfigurationRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $serviceName = $input->offsetGet(offset: 'serviceName');

        $response = $this->twilioClient->updateVerifyService(serviceName: $serviceName);

        if (200 === $response['statusCode']) {
            $updatedName = $response['data']['friendly_name'];

            $twilioServiceNameConfig = $this->externalServiceConfigurationRepository->findOneBy(criteria: [
                'type' => ExternalServiceConfiguration::TWILIO_VERIFY_SERVICE_NAME,
            ]);
            $twilioServiceNameConfig->setValue(value: $updatedName);

            $this->em->flush();

            return ['serviceName' => $updatedName, 'errorCode' => null];
        }

        return ['errorCode' => self::TWILIO_API_ERROR];
    }
}
