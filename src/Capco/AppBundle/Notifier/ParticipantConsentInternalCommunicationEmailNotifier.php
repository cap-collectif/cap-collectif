<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\ParticipantConsentInternalCommunicationEmailMessage;
use Capco\AppBundle\Mailer\Message\ParticipantConsentInternalCommunicationRegisterEmailMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\Routing\RouterInterface;

class ParticipantConsentInternalCommunicationEmailNotifier extends BaseNotifier
{
    public function __construct(
        RouterInterface $router,
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        LocaleResolver $localeResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function sendConfirmConsentInternalCommunicationEmail(string $email, string $confirmationUrl): void
    {
        $params = ['confirmationUrl' => $confirmationUrl];

        $this->mailer->createAndSendMessage(
            type: ParticipantConsentInternalCommunicationEmailMessage::class,
            element: null,
            params: $params,
            recipient: null,
            recipientEmail: $email
        );
    }

    public function sendRegisterEmail(string $email, string $redirectUrl): void
    {
        $params = ['redirectUrl' => $redirectUrl];

        $this->mailer->createAndSendMessage(
            type: ParticipantConsentInternalCommunicationRegisterEmailMessage::class,
            element: null,
            params: $params,
            recipient: null,
            recipientEmail: $email
        );
    }
}
