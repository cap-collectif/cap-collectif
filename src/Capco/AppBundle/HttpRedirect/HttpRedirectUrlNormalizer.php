<?php

namespace Capco\AppBundle\HttpRedirect;

use Capco\AppBundle\Entity\SiteSettings;
use Capco\AppBundle\Repository\SiteSettingsRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class HttpRedirectUrlNormalizer
{
    public function __construct(
        private readonly SiteSettingsRepository $siteSettingsRepository,
        private readonly string $routerRequestContextHost,
        private readonly RequestStack $requestStack
    ) {}

    public function normalizeSourceUrl(string $sourceUrl): string
    {
        $sourceUrl = trim(string: $sourceUrl);

        if ('' === $sourceUrl) {
            return $sourceUrl;
        }

        if (!preg_match(pattern: '#^https?://#i', subject: $sourceUrl)) {
            return '';
        }

        $parts = parse_url(url: $sourceUrl);
        if (false === $parts || empty($parts['host'])) {
            return '';
        }
        $host = strtolower(string: (string) $parts['host']);
        if (!\in_array(needle: $host, haystack: $this->getAllowedSourceHosts(), strict: true)) {
            return '';
        }
        $path = $this->normalizePath(path: $parts['path'] ?? '/');
        $query = isset($parts['query']) ? '?' . $this->normalizeQuery(query: $parts['query']) : '';

        return $path . $query;
    }

    private function normalizePath(string $path): string
    {
        $segments = explode(separator: '/', string: $path);
        $transform = fn (string $segment): string => $this->normalizeUrlComponent(value: $segment, isPathSegment: true);

        $normalizedSegments = [];

        foreach ($segments as $key => $segment) {
            $normalizedSegments[$key] = $transform(segment: $segment);
        }

        return implode(separator: '/', array: $normalizedSegments);
    }

    private function normalizeQuery(string $query): string
    {
        $transform = function (string $part): string {
            $pair = explode(separator: '=', string: $part, limit: 2);
            $key = $this->normalizeUrlComponent(value: $pair[0], isPathSegment: false);
            if (1 === \count(value: $pair)) {
                return $key;
            }

            return $key . '=' . $this->normalizeUrlComponent(value: $pair[1], isPathSegment: false);
        };

        $mappedValues = [];

        foreach (explode(separator: '&', string: $query) as $key2 => $part) {
            $mappedValues[$key2] = $transform(part: $part);
        }

        return implode(
            separator: '&',
            array: $mappedValues
        );
    }

    private function normalizeUrlComponent(string $value, bool $isPathSegment): string
    {
        $normalized = '';
        $allowedAsciiPattern = $isPathSegment
            ? '/^[A-Za-z0-9\-._~!$&\'()*+,;=:@]$/'
            : '/^[A-Za-z0-9\-._~!$\'()*+,;=:@\/?]$/';

        $parts = preg_split(pattern: '/(%[0-9A-Fa-f]{2})/', subject: $value, limit: -1, flags: \PREG_SPLIT_DELIM_CAPTURE | \PREG_SPLIT_NO_EMPTY);
        if (false === $parts) {
            return $normalized;
        }

        foreach ($parts as $part) {
            if (preg_match(pattern: '/^%[0-9A-Fa-f]{2}$/', subject: $part)) {
                $normalized .= strtoupper(string: $part);

                continue;
            }

            $chars = preg_split(pattern: '//u', subject: $part, limit: -1, flags: \PREG_SPLIT_NO_EMPTY);
            if (false === $chars) {
                continue;
            }

            foreach ($chars as $char) {
                if (1 === \strlen(string: $char) && preg_match(pattern: $allowedAsciiPattern, subject: $char)) {
                    $normalized .= $char;
                } else {
                    $normalized .= rawurlencode(string: $char);
                }
            }
        }

        return $normalized;
    }

    /**
     * @return string[]
     */
    private function getAllowedSourceHosts(): array
    {
        $siteSettings = $this->siteSettingsRepository->findSiteSetting() ?? new SiteSettings();

        $hosts = [
            strtolower(string: $this->routerRequestContextHost),
            strtolower(string: $siteSettings->getCapcoDomain()),
        ];
        $requestHost = $this->requestStack->getCurrentRequest()?->getHost();
        if (\is_string(value: $requestHost) && '' !== trim(string: $requestHost)) {
            $hosts[] = strtolower(string: trim(string: $requestHost));
        }
        $customDomain = $siteSettings->getCustomDomain();
        if (\is_string(value: $customDomain) && '' !== trim(string: $customDomain)) {
            $hosts[] = strtolower(string: trim(string: $customDomain));
        }

        return array_values(array: array_unique(array: $hosts));
    }
}
