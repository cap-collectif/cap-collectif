<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Enum\ParticipationWorkflowParticipantEmailType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\ParticipationWorkflow\ConfirmationParticipationParticipantEmailSender;
use Capco\AppBundle\Service\ParticipationWorkflow\MagicLinkEmailSender;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class SendParticipantEmailWorkflowMutation implements MutationInterface
{
    use MutationTrait;

    public const EMAIL_RECENTLY_SENT = 'EMAIL_RECENTLY_SENT';

    public function __construct(
        private UserRepository $userRepository,
        private MagicLinkEmailSender $magicLinkEmailSender,
        private ConfirmationParticipationParticipantEmailSender $confirmationParticipationParticipantEmailSender
    ) {}

    /**
     * @return array{'errorCode': null|string, 'redirectUrl'?: null|string}
     */
    public function __invoke(Argument $argument): array
    {
        $this->formatInput(input: $argument);

        $participantToken = $argument->offsetGet(offset: 'participantToken');
        $email = $argument->offsetGet(offset: 'email');
        $redirectUrl = $argument->offsetGet(offset: 'redirectUrl');
        $emailType = $argument->offsetGet(offset: 'emailType');

        $user = $this->userRepository->findOneBy(criteria: ['email' => $email, 'confirmationToken' => null]);
        $participantAlreadyHasAnAccount = $user && $user->getEmail() === $email;

        if ($participantAlreadyHasAnAccount) {
            return $this->sendMagicLink(emailType: $emailType, email: $email, redirectUrl: $redirectUrl);
        }

        if (ParticipationWorkflowParticipantEmailType::MAGIC_LINK === $emailType) {
            return ['errorCode' => null];
        }

        return $this->sendParticipantConfirmationEmail(email: $email, participantToken: $participantToken, redirectUrl: $redirectUrl);
    }

    /**
     * @return array{'errorCode': null|string, 'redirectUrl': null|string}
     */
    private function sendMagicLink(string $emailType, string $email, string $redirectUrl): array
    {
        $magicLinkTemplateVariant = ParticipationWorkflowParticipantEmailType::MAGIC_LINK === $emailType ? MagicLinkEmailSender::DEFAULT : MagicLinkEmailSender::ACCOUNT_DETECTED;
        $response = $this->magicLinkEmailSender->send(email: $email, redirectUrl: $redirectUrl, variant: $magicLinkTemplateVariant);

        return ['errorCode' => $response['errorCode'], 'redirectUrl' => $response['confirmationUrl']];
    }

    /**
     * @return array{'errorCode': null|string, 'redirectUrl': null|string}
     */
    private function sendParticipantConfirmationEmail(string $email, string $participantToken, string $redirectUrl): array
    {
        $response = $this->confirmationParticipationParticipantEmailSender->send(token: $participantToken, email: $email, redirectUrl: $redirectUrl);

        return ['errorCode' => $response['errorCode'], 'redirectUrl' => $response['confirmationUrl']];
    }
}
