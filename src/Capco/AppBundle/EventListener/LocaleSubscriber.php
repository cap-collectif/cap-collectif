<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Resolver\RequestLocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\DateHelper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class LocaleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly SiteParameterResolver $siteParameters,
        private readonly Manager $toggleManager,
        private readonly RequestLocaleResolver $requestLocaleResolver
    ) {}

    public function onKernelRequest(RequestEvent $event)
    {
        $timeZone = $this->siteParameters->getValue(key: 'global.timezone');
        if ($timeZone && date_default_timezone_get() !== $timeZone) {
            date_default_timezone_set(timezoneId: DateHelper::clearTimeZone(timezone: $timeZone));
        }

        $request = $event->getRequest();

        $resolvedLocale = $this->requestLocaleResolver->resolve(request: $request);
        $request->setLocale(locale: $resolvedLocale);
        $request->attributes->set(key: '_locale', value: $resolvedLocale);
        $this->persistLocale(request: $request, locale: $resolvedLocale);
    }

    public static function getSubscribedEvents()
    {
        return [
            // must be registered before (i.e. with a higher priority than) the default Locale listener
            KernelEvents::REQUEST => [['onKernelRequest', 15]],
        ];
    }

    private function persistLocale(Request $request, string $locale): void
    {
        if (!$this->toggleManager->isActive(name: Manager::multilangue)) {
            return;
        }

        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        if ($session->get(name: '_locale') !== $locale) {
            $session->set(name: '_locale', value: $locale);
        }
    }
}
