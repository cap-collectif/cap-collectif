<?php

namespace Capco\AppBundle\GraphQL\Resolver\Locale;

use Capco\AppBundle\Repository\LocaleRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class GraphQLLocaleResolver
{
    /**
     * @var array<string, string>
     */
    private array $validatedLocales = [];

    private ?string $cachedRequestLocale = null;

    public function __construct(
        private readonly LocaleRepository $localeRepository,
        private readonly RequestStack $requestStack
    ) {}

    public function resolve(mixed $args = null): string
    {
        $localeFromArgs = $this->extractLocaleFromArgs(args: $args);
        if (null !== $localeFromArgs) {
            return $this->getValidLocale(locale: $localeFromArgs);
        }

        if (null !== $this->cachedRequestLocale) {
            return $this->cachedRequestLocale;
        }

        $request = $this->requestStack->getCurrentRequest();
        $requestLocale = $request instanceof Request ? $request->getLocale() : null;
        $this->cachedRequestLocale = $this->getValidLocale(locale: $requestLocale);

        return $this->cachedRequestLocale;
    }

    public function resolveFromRequest(?Request $request, mixed $args = null): string
    {
        $localeFromArgs = $this->extractLocaleFromArgs(args: $args);
        if (null !== $localeFromArgs) {
            return $this->getValidLocale(locale: $localeFromArgs);
        }

        return $this->getValidLocale(locale: $request?->getLocale());
    }

    private function getValidLocale(?string $locale): string
    {
        $cacheKey = $locale ?? '__default';
        if (!isset($this->validatedLocales[$cacheKey])) {
            $this->validatedLocales[$cacheKey] = $this->localeRepository->getValidCode(userLocaleCode: $locale);
        }

        return $this->validatedLocales[$cacheKey];
    }

    private function extractLocaleFromArgs(mixed $args): ?string
    {
        if (!\is_array(value: $args)) {
            return null;
        }

        $locale = $args['locale'] ?? null;
        if (!\is_string(value: $locale) || '' === $locale) {
            return null;
        }

        return $locale;
    }
}
