<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Resolver\LocalizedPathResolver;
use Capco\AppBundle\Router\DefaultPatternGenerationStrategy;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class LocalePrefixCanonicalRedirectSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Manager $toggleManager,
        private readonly LocaleRepository $localeRepository,
        private readonly LocalizedPathResolver $localizedPathResolver
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [['onKernelRequest', 17]],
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

        if ($this->isTechnicalRequest(request: $request)) {
            return;
        }

        if ($this->isSonataAdminRequest(request: $request)) {
            return;
        }

        $pathInfo = $request->getPathInfo();
        if (!$this->isBarePrefixPath(pathInfo: $pathInfo)) {
            return;
        }

        $prefix = ltrim(string: $pathInfo, characters: '/');
        $resolvedLocale = $this->resolveLocaleFromPrefix(prefix: $prefix);
        if (null === $resolvedLocale) {
            return;
        }

        $request->setLocale(locale: $resolvedLocale);
        $request->attributes->set(key: '_locale', value: $resolvedLocale);

        $targetPath = $this->localizedPathResolver->getCanonicalPathForLocale(path: $pathInfo, localeCode: $resolvedLocale);
        $targetUri = $request->getBaseUrl() . $targetPath;
        $queryString = (string) $request->server->get(key: 'QUERY_STRING', default: '');
        if ('' !== $queryString) {
            $targetUri .= '?' . $queryString;
        }

        $currentUri = $request->getBaseUrl() . $pathInfo;
        if ('' !== $queryString) {
            $currentUri .= '?' . $queryString;
        }

        if ($targetUri === $currentUri) {
            return;
        }

        $event->setResponse(response: new RedirectResponse(url: $targetUri));
    }

    private function isBarePrefixPath(string $pathInfo): bool
    {
        if ('/' === $pathInfo || str_ends_with(haystack: $pathInfo, needle: '/')) {
            return false;
        }

        $trimmed = ltrim(string: $pathInfo, characters: '/');
        if ('' === $trimmed) {
            return false;
        }

        return !str_contains(haystack: $trimmed, needle: '/');
    }

    private function resolveLocaleFromPrefix(string $prefix): ?string
    {
        $normalizedPrefix = strtolower(string: $prefix);
        foreach ($this->localeRepository->findPublishedLocales() as $locale) {
            $localeCode = $locale->getCode();
            if (DefaultPatternGenerationStrategy::getLocalePrefix(locale: $localeCode) === $normalizedPrefix) {
                return $localeCode;
            }
        }

        return null;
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
