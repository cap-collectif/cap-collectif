<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\RuntimeExtensionInterface;

class ReactIntlRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly SiteParameterResolver $resolver,
        private readonly RequestStack $requestStack
    ) {}

    public function getLocale(): string
    {
        $request = $this->requestStack->getMasterRequest();

        return $request->getLocale();
    }

    public function getTimeZone(): string
    {
        // by default the time zone id Europe/Paris, but if we change it can be America/Toronto (GMT-05:00)
        // so we picked the first part
        $timeZone = $this->resolver->getValue(key: 'global.timezone');

        return explode(separator: ' ', string: (string) $timeZone)[0];
    }
}
