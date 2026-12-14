<?php

namespace Capco\AppBundle\Notifier\Participant;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantConfirmNewEmailUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Participant\ParticipantConfirmEmailMessage;
use Capco\AppBundle\Notifier\BaseNotifier;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\RouterInterface;

final class ParticipantNotifier extends BaseNotifier
{
    public function __construct(
        RouterInterface $router,
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        private readonly ParticipantConfirmNewEmailUrlResolver $participantConfirmNewEmailUrlResolver,
        private readonly LoggerInterface $logger,
        LocaleResolver $localeResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function sendEmailConfirmation(Participant $participant, string $redirectUrl, string $participationCookies): void
    {
        if (null === $participant->getNewEmailToConfirm()) {
            $this->logger->error(message: __METHOD__ . ' participant new email must exist');

            return;
        }

        if (null === $participant->getNewEmailConfirmationToken()) {
            $this->logger->error(message: __METHOD__ . ' participant new email confirmation token must exist');

            return;
        }

        $this->mailer->createAndSendMessage(
            type: ParticipantConfirmEmailMessage::class,
            element: $participant,
            params: ['confirmationURL' => $this->participantConfirmNewEmailUrlResolver->__invoke(participant: $participant, redirectUrl: $redirectUrl, participationCookies: $participationCookies)],
            recipient: $participant,
            recipientEmail: $participant->getNewEmailToConfirm()
        );
    }
}
