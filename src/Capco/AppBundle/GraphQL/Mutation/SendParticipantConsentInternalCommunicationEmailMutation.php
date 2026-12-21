<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Exception\RecentlySentException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\EmailRateLimiter;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class SendParticipantConsentInternalCommunicationEmailMutation implements MutationInterface
{
    use MutationTrait;

    public const EMAIL_RECENTLY_SENT = 'EMAIL_RECENTLY_SENT';

    public function __construct(
        private readonly Publisher $publisher,
        private readonly ParticipantHelper $participantHelper,
        private readonly ParticipationCookieManager $participationCookieManager,
        private readonly EmailRateLimiter $emailRateLimiter
    ) {}

    /**
     * @return array{participant: ?Participant, errorCode?: string}
     *
     * @throws ParticipantNotFoundException
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $email = $input->offsetGet(offset: 'email');
        $token = $input->offsetGet(offset: 'participantToken');

        $participant = $this->participantHelper->getParticipantByToken(token: $token);

        try {
            $this->rateLimit(email: $email);
        } catch (RecentlySentException) {
            return ['errorCode' => self::EMAIL_RECENTLY_SENT, 'participant' => $participant];
        }

        $body = json_encode(value: [
            'email' => $email,
            'token' => $token,
            'consent_internal_communication' => $participant->isConsentInternalCommunication(),
            'participation_cookies' => $this->participationCookieManager->all(),
        ]);

        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::PARTICIPANT_CONSENT_INTERNAL_COMMUNICATION_EMAIL,
            message: new Message(
                body: $body ?: null
            )
        );

        return ['participant' => $participant];
    }

    private function rateLimit(string $email): void
    {
        $encodedEmail = base64_encode(string: $email);
        $cacheKey = "consent_internal_communication.email.{$encodedEmail}";
        $this->emailRateLimiter->rateLimit(cacheKey: $cacheKey);
    }
}
