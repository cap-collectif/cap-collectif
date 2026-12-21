<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Reporting\ReportingCreateMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ReportNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        protected TranslatorInterface $translator,
        protected UrlResolver $urlResolver,
        RouterInterface $router,
        LocaleResolver $localeResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onCreate(Reporting $report): void
    {
        $type = $this->translator->trans(
            id: Reporting::$statusesLabels[$report->getStatus()],
            parameters: [],
            domain: 'CapcoAppBundle'
        );
        $this->mailer->createAndSendMessage(type: ReportingCreateMessage::class, element: $report, params: [
            'type' => $type,
            'elementURL' => $this->urlResolver->getObjectUrl(object: $report->getRelatedObject(), absolute: true),
            'adminURL' => $this->urlResolver->getReportedUrl(reportingId: $report->getId(), absolute: true),
            'router' => $this->router,
        ]);
    }
}
