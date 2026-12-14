<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Resolver\LocalizedPathResolver;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class LegacyTlCanonicalRedirectSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Manager $toggleManager,
        private readonly LocaleRepository $localeRepository,
        private readonly LocalizedPathResolver $localizedPathResolver
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [['onKernelRequest', 16]],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (!$this->toggleManager->isActive(name: Manager::multilangue)) {
            return;
        }

        $request = $event->getRequest();
        if (!\in_array(needle: $request->getMethod(), haystack: [Request::METHOD_GET, Request::METHOD_HEAD], strict: true)) {
            return;
        }

        $queryLocale = $request->query->get(key: 'tl');
        if (!\is_string(value: $queryLocale) || '' === $queryLocale) {
            return;
        }

        if ($this->isTechnicalRequest(request: $request)) {
            return;
        }

        if ($this->isSonataAdminRequest(request: $request)) {
            return;
        }

        $resolvedLocale = $this->localeRepository->getValidCode(userLocaleCode: $queryLocale);
        $targetPath = $this->localizedPathResolver->getCanonicalPathForLocale(
            path: $request->getPathInfo(),
            localeCode: $resolvedLocale
        );

        $targetQuery = $request->query->all();
        unset($targetQuery['tl']);

        $targetUri = $request->getBaseUrl() . $targetPath;
        $queryString = http_build_query(data: $targetQuery);
        if ('' !== $queryString) {
            $targetUri .= '?' . $queryString;
        }

        $currentUriWithoutTl = $request->getBaseUrl() . $request->getPathInfo();
        $currentQuery = $request->query->all();
        unset($currentQuery['tl']);
        $currentQueryString = http_build_query(data: $currentQuery);
        if ('' !== $currentQueryString) {
            $currentUriWithoutTl .= '?' . $currentQueryString;
        }

        if ($targetUri === $currentUriWithoutTl) {
            return;
        }

        $event->setResponse(response: new RedirectResponse(url: $targetUri));
    }

    private function isSonataAdminRequest(Request $request): bool
    {
        $route = $request->attributes->get(key: '_route');
        if (\is_string(value: $route)) {
            if (str_starts_with(haystack: $route, needle: '_sonata') || str_starts_with(haystack: $route, needle: 'admin_') || str_starts_with(haystack: $route, needle: 'capco_admin')) {
                return true;
            }
        }

        $pathInfo = $request->getPathInfo();
        if (str_starts_with(haystack: $pathInfo, needle: '/admin')) {
            return true;
        }

        return $request->query->has(key: '_sonata_admin') || $request->query->has(key: '_sonata_name');
    }

    private function isTechnicalRequest(Request $request): bool
    {
        $pathInfo = $request->getPathInfo();
        foreach (['/api', '/graphql', '/graphiql', '/login', '/_wdt', '/_profiler'] as $excludedPrefix) {
            if (str_starts_with(haystack: $pathInfo, needle: $excludedPrefix)) {
                return true;
            }
        }

        $route = $request->attributes->get(key: '_route');
        if (!\is_string(value: $route)) {
            return false;
        }

        foreach (['capco_api_', 'capco_graph', 'hwi_', 'fos_user'] as $excludedRoutePrefix) {
            if (str_starts_with(haystack: $route, needle: $excludedRoutePrefix)) {
                return true;
            }
        }

        return \in_array(
            needle: $route,
            haystack: ['facebook_login', 'google_login', 'openid_login', 'franceconnect_login'],
            strict: true
        );
    }
}
