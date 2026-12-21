<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Follower\FollowerActivitiesMessage;
use Capco\AppBundle\Model\UserActivity;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\SiteColor\Resolver as SiteColorResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\RouterInterface;

final class FollowerNotifier extends BaseNotifier
{
    protected \DateTime $sendAt;

    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        protected UrlResolver $urlResolver,
        protected LoggerInterface $logger,
        RouterInterface $router,
        LocaleResolver $localeResolver,
        private readonly SiteColorResolver $siteColorResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
        $this->siteParams = $siteParams;
    }

    public function setSendAt(string $relativeTime): void
    {
        $this->sendAt = (new \DateTime(datetime: $relativeTime))->setTimezone(
            timezone: new \DateTimeZone(timezone: 'Europe/Paris')
        );
    }

    public function onReportActivities(UserActivity $userActivity): void
    {
        $recipient = new User();
        $recipient->setUsername(username: $userActivity->getUsername());
        $recipient->setEmail(email: $userActivity->getEmail());
        $recipient->setLocale(locale: $userActivity->getLocale());

        $this->mailer->createAndSendMessage(
            type: FollowerActivitiesMessage::class,
            element: $userActivity,
            params: [
                'sendAt' => $this->sendAt,
                'primaryColor' => $this->siteColorResolver->getValue(key: 'color.btn.primary.bg'),
                'primaryTextColor' => $this->siteColorResolver->getValue(key: 'color.btn.primary.text'),
            ],
            recipient: $recipient
        );
    }
}
