<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Contribution\ContributionModerationMessage;
use Capco\AppBundle\Model\Contribution;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\Routing\RouterInterface;

final class ContributionNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        protected UrlResolver $urlResolver,
        RouterInterface $router,
        LocaleResolver $localeResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onModeration(Contribution $contribution, bool $includeTrashUrl = true, ?string $reason = null): void
    {
        $author = $contribution->getAuthor();
        if (!$author instanceof ContributorInterface || !$author->getEmail()) {
            return;
        }

        $params = [
            'trashURL' => $includeTrashUrl ? $this->urlResolver->getObjectUrl(object: $contribution, absolute: true) : null,
            'baseURL' => $this->getBaseUrl(),
            'siteName' => $this->getSiteName(),
            'siteURL' => $this->getSiteUrl(),
            'platformName' => $this->getSiteName(),
        ];
        if (null !== $reason) {
            $params['moderationReason'] = $reason;
        }

        $this->mailer->createAndSendMessage(
            type: ContributionModerationMessage::class,
            element: $contribution,
            params: $params,
            recipient: $author
        );
    }
}
