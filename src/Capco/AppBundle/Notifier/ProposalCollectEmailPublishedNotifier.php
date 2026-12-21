<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalCollectEmailPublishedMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\Routing\RouterInterface;

class ProposalCollectEmailPublishedNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        RouterInterface $router,
        LocaleResolver $localeResolver,
        private readonly ProposalUrlResolver $proposalUrlResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onPublish(Proposal $proposal): void
    {
        $confirmationUrl = $this->router->generate(name: 'app_proposal_consent_internal_communication', parameters: ['token' => $proposal->getConsentInternalCommunicationToken()], referenceType: RouterInterface::ABSOLUTE_URL);
        $proposalUrl = $this->proposalUrlResolver->__invoke(proposal: $proposal);

        $formatter = new \IntlDateFormatter(
            'fr_FR',
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::SHORT
        );
        datefmt_set_pattern(formatter: $formatter, pattern: 'd MMMM y à HH\'h\'mm');

        $publishedAt = datefmt_format(formatter: $formatter, datetime: $proposal->getPublishedAt());

        $this->mailer->createAndSendMessage(
            type: ProposalCollectEmailPublishedMessage::class,
            element: $proposal,
            params: [
                'baseUrl' => $this->getBaseUrl(),
                'siteName' => $this->getSiteName(),
                'confirmationUrl' => $confirmationUrl,
                'proposalUrl' => $proposalUrl,
                'publishedAt' => $publishedAt,
            ],
            recipient: $proposal->getAuthor()
        );
    }
}
