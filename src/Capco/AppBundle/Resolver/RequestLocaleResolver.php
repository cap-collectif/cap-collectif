<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Router\DefaultPatternGenerationStrategy;
use Capco\AppBundle\Toggle\Manager;
use Negotiation\LanguageNegotiator;
use Symfony\Component\HttpFoundation\Request;

class RequestLocaleResolver
{
    public function __construct(
        private readonly LocaleRepository $localeRepository,
        private readonly Manager $toggleManager
    ) {}

    public function resolve(Request $request): string
    {
        if (!$this->toggleManager->isActive(name: Manager::multilangue)) {
            return $this->localeRepository->getValidCode();
        }

        $routeLocale = $request->attributes->get(key: '_locale');
        if (\is_string(value: $routeLocale) && '' !== $routeLocale) {
            return $this->localeRepository->getValidCode(userLocaleCode: $routeLocale);
        }

        $pathPrefixLocale = $this->resolvePathPrefixLocale(request: $request);
        if (null !== $pathPrefixLocale) {
            return $pathPrefixLocale;
        }

        $cookieLocale = $request->cookies->get(key: 'locale');
        if (
            \is_string(value: $cookieLocale)
            && '' !== $cookieLocale
            && $this->localeRepository->isCodePublished(userLocaleCode: $cookieLocale)
        ) {
            return $cookieLocale;
        }

        $sessionLocale = $this->getSessionLocale(request: $request);
        if (null !== $sessionLocale) {
            return $sessionLocale;
        }

        $acceptLanguageLocale = $this->resolveAcceptLanguageLocale(request: $request);
        if (null !== $acceptLanguageLocale) {
            return $acceptLanguageLocale;
        }

        return $this->localeRepository->getValidCode(userLocaleCode: $request->getLocale() ?: null);
    }

    private function getSessionLocale(Request $request): ?string
    {
        if (!$request->hasSession()) {
            return null;
        }

        $locale = $request->getSession()->get(name: '_locale');
        if (!\is_string(value: $locale) || '' === $locale) {
            return null;
        }

        return $this->localeRepository->isCodePublished(userLocaleCode: $locale) ? $locale : null;
    }

    private function resolveAcceptLanguageLocale(Request $request): ?string
    {
        $acceptLanguages = $request->headers->get(key: 'Accept-Language');
        if (!\is_string(value: $acceptLanguages) || '' === $acceptLanguages) {
            return null;
        }

        $transform = static fn (Locale $locale): string => $locale->getCode();

        $availableLocales = [];

        foreach ($this->localeRepository->findPublishedLocales() as $key => $locale) {
            $availableLocales[$key] = $transform(locale: $locale);
        }
        if ([] === $availableLocales) {
            return null;
        }

        $bestLanguage = (new LanguageNegotiator())->getBest(header: $acceptLanguages, priorities: $availableLocales);

        return $bestLanguage ? $bestLanguage->getValue() : null;
    }

    private function resolvePathPrefixLocale(Request $request): ?string
    {
        $pathInfo = $request->getPathInfo();
        if (!\is_string(value: $pathInfo) || '' === $pathInfo || '/' === $pathInfo) {
            return null;
        }

        $firstSegment = explode(separator: '/', string: ltrim(string: $pathInfo, characters: '/'))[0] ?? null;
        if (!\is_string(value: $firstSegment) || '' === $firstSegment) {
            return null;
        }

        $normalizedPrefix = strtolower(string: $firstSegment);
        foreach ($this->localeRepository->findPublishedLocales() as $locale) {
            $localeCode = $locale->getCode();
            if (DefaultPatternGenerationStrategy::getLocalePrefix(locale: $localeCode) === $normalizedPrefix) {
                return $localeCode;
            }
        }

        return null;
    }
}
