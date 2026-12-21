<?php

namespace Capco\AppBundle\GraphQL\Mutation\Participant;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\ParticipationWorkflow\ConfirmationParticipationParticipantEmailSender;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class SendConfirmationEmailParticipantMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private ConfirmationParticipationParticipantEmailSender $confirmationParticipationParticipantEmailSender
    ) {}

    /**
     * @return array{errorCode: ?string, confirmationUrl: ?string}
     */
    public function __invoke(Argument $argument): array
    {
        $this->formatInput(input: $argument);

        $token = $argument->offsetGet(offset: 'token');
        $email = $argument->offsetGet(offset: 'email');
        $redirectUrl = $argument->offsetGet(offset: 'redirectUrl');

        return $this->confirmationParticipationParticipantEmailSender->send(token: $token, email: $email, redirectUrl: $redirectUrl);
    }
}
