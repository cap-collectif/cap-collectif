<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

abstract class BaseNotifier
{
    private ?string $baseUrl = null;
    private ?string $siteName = null;
    private ?string $siteUrl = null;
    private ?string $organizationName = null;

    public function __construct(
        protected MailerService $mailer,
        protected SiteParameterResolver $siteParams,
        protected RouterInterface $router,
        protected LocaleResolver $localeResolver
    ) {}

    protected function getBaseUrl(): ?string
    {
        $this->baseUrl ??= $this->router->generate(
            name: 'app_homepage',
            parameters: ['_locale' => $this->localeResolver->getDefaultLocaleCodeForRequest()],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );

        return $this->baseUrl;
    }

    protected function getSiteName(): ?string
    {
        $this->siteName ??= $this->siteParams->getValue(key: 'global.site.fullname');

        return $this->siteName;
    }

    protected function getSiteUrl(): ?string
    {
        $this->siteUrl ??= $this->siteParams->getValue(key: 'global.site.url');

        return $this->siteUrl;
    }

    protected function getOrganizationName(): ?string
    {
        $this->organizationName ??= $this->siteParams->getValue(key: 'global.site.organization_name');

        return $this->organizationName;
    }
}
