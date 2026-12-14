<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Router\DefaultPatternGenerationStrategy;

class LocalizedPathResolver
{
    public function __construct(
        private readonly LocaleResolver $localeResolver,
        private readonly LocaleRepository $localeRepository
    ) {}

    public function getCanonicalPathForLocale(string $path, string $localeCode): string
    {
        $normalizedPath = self::normalizePath(path: $path);
        $basePath = $this->stripLocalePrefix(path: $normalizedPath);
        $defaultLocale = $this->localeResolver->getDefaultLocaleCode();

        if ($localeCode === $defaultLocale) {
            return $basePath;
        }

        $prefix = DefaultPatternGenerationStrategy::getLocalePrefix(locale: $localeCode);

        if ('/' === $basePath) {
            return '/' . $prefix . '/';
        }

        return '/' . $prefix . $basePath;
    }

    public function stripLocalePrefix(string $path): string
    {
        $normalizedPath = self::normalizePath(path: $path);
        $parts = array_values(array: array_filter(
            array: explode(separator: '/', string: $normalizedPath),
            callback: static fn (string $value): bool => '' !== $value
        ));

        if (isset($parts[0]) && \in_array(needle: $parts[0], haystack: $this->getPublishedLocalePrefixes(), strict: true)) {
            array_shift(array: $parts);
        }

        if ([] === $parts) {
            return '/';
        }

        return '/' . implode(separator: '/', array: $parts);
    }

    /**
     * @return string[]
     */
    private function getPublishedLocalePrefixes(): array
    {
        $transform = static fn (Locale $locale): string => DefaultPatternGenerationStrategy::getLocalePrefix(locale: $locale->getCode());

        $prefixes = [];

        foreach ($this->localeRepository->findPublishedLocales() as $key => $locale) {
            $prefixes[$key] = $transform(locale: $locale);
        }

        return array_values(array: array_unique(array: $prefixes));
    }

    private static function normalizePath(string $path): string
    {
        if ('' === $path) {
            return '/';
        }

        if ('/' !== $path[0]) {
            return '/' . ltrim(string: $path, characters: '/');
        }

        return $path;
    }
}
