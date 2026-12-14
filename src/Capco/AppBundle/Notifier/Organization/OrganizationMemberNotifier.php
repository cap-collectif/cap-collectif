<?php

namespace Capco\AppBundle\Notifier\Organization;

use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Organization\InvitationMessage;
use Capco\AppBundle\Notifier\BaseNotifier;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Routing\RouterInterface;

final class OrganizationMemberNotifier extends BaseNotifier
{
    protected Publisher $publisher;
    protected EntityManagerInterface $entityManager;
    protected LoggerInterface $logger;

    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        RouterInterface $router,
        LocaleResolver $localeResolver,
        private readonly UrlResolver $urlResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onNewInvitation(PendingOrganizationInvitation $invitation): bool
    {
        return $this->mailer->createAndSendMessage(
            type: InvitationMessage::class,
            element: $invitation,
            params: [
                'organizationName' => $this->getOrganizationName(),
                'invitationUrl' => $this->urlResolver->getObjectUrl(object: $invitation, absolute: true),
                'plateformName' => $this->getSiteName(),
                'siteName' => $this->getSiteName(),
                'baseUrl' => $this->getBaseUrl(),
                'siteUrl' => $this->getSiteUrl(),
            ],
            recipient: $invitation->getUser()
        );
    }
}
