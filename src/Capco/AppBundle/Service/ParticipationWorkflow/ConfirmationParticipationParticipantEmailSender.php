<?php

namespace Capco\AppBundle\Service\ParticipationWorkflow;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Exception\RecentlySentException;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantConfirmNewEmailUrlResolver;
use Capco\AppBundle\Service\EmailRateLimiter;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Validator\Constraints\NotThrowableEmail;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ConfirmationParticipationParticipantEmailSender implements MutationInterface
{
    public const EMAIL_ALREADY_CONFIRMED = 'EMAIL_ALREADY_CONFIRMED';
    public const EMAIL_RECENTLY_SENT = 'EMAIL_RECENTLY_SENT';
    public const EMAIL_THROWABLE = 'EMAIL_THROWABLE';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly Publisher $publisher,
        private readonly TokenGenerator $tokenGenerator,
        private readonly ParticipantHelper $participantHelper,
        private readonly EmailRateLimiter $emailRateLimiter,
        private readonly ParticipantConfirmNewEmailUrlResolver $participantConfirmNewEmailUrlResolver,
        private readonly KernelInterface $kernel,
        private readonly ParticipationCookieManager $participationCookieManager,
        private readonly ValidatorInterface $validator
    ) {}

    /**
     * @return array{'errorCode': null|string, 'confirmationUrl': null|string}
     */
    public function send(string $token, string $email, string $redirectUrl): array
    {
        $participant = $this->participantHelper->getParticipantByToken($token);

        if (\count($this->validator->validate($email, new NotThrowableEmail())) > 0) {
            return ['errorCode' => self::EMAIL_THROWABLE, 'confirmationUrl' => null];
        }

        $currentEmail = $participant->getEmail();
        $pendingEmail = $participant->getNewEmailToConfirm();
        // The worker sends to the pending address, so a stale one could bypass the disposable email check.
        if ($currentEmail !== $email || (null !== $pendingEmail && $pendingEmail !== $email)) {
            $confirmationToken = $this->tokenGenerator->generateToken();
            $participant->setConfirmationToken($confirmationToken);
            $participant->setNewEmailToConfirm($email);
            $participant->setNewEmailConfirmationToken($confirmationToken);
        }

        if ($participant->isEmailConfirmed() && !$participant->getNewEmailToConfirm()) {
            $this->logger->warning('Already confirmed.');

            return ['errorCode' => self::EMAIL_ALREADY_CONFIRMED, 'confirmationUrl' => null];
        }

        try {
            $this->rateLimit($email);
        } catch (RecentlySentException) {
            return ['errorCode' => self::EMAIL_RECENTLY_SENT, 'confirmationUrl' => null];
        }

        $participationCookies = $this->participationCookieManager->all();
        if ($participant->getNewEmailToConfirm()) {
            $payload = json_encode([
                'participantId' => $participant->getId(),
                'redirectUrl' => $redirectUrl,
                'participationCookies' => $participationCookies,
            ]);

            if ($payload) {
                // The worker loads the pending email and token from the database.
                $this->em->flush();
                $this->publisher->publish(
                    CapcoAppBundleMessagesTypes::PARTICIPANT_CONFIRMATION_EMAIL,
                    new Message(
                        $payload
                    )
                );
            }
        }

        $participant->setEmailConfirmationSentAt(new \DateTime());
        $this->em->flush();

        $confirmationUrl = null;
        if ('test' === $this->kernel->getEnvironment()) {
            $confirmationUrl = $this->participantConfirmNewEmailUrlResolver->__invoke($participant, $redirectUrl, $participationCookies);
        }

        return ['errorCode' => null, 'confirmationUrl' => $confirmationUrl];
    }

    private function rateLimit(string $email): void
    {
        $encodedEmail = base64_encode($email);
        $cacheKey = "participant.confirmation.email.{$encodedEmail}";
        $this->emailRateLimiter->rateLimit($cacheKey);
    }
}
