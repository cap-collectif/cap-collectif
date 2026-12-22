<?php

declare(strict_types=1);

namespace Capco\UserBundle\Security\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class RedirectUrlSanitizer
{
    public function __construct(private readonly RequestStack $requestStack) {}

    public function sanitize(string $url): ?string
    {
        if (0 !== preg_match(pattern: '/[\x00-\x20\x7F]/', subject: $url)) {
            return null;
        }

        $url = preg_replace(pattern: '/<script\b[^>]*>(.*?)<\/script>/is', replacement: '', subject: $url);
        if (!\is_string(value: $url)) {
            return null;
        }

        if (str_contains(haystack: $url, needle: '\\') || false !== stripos(haystack: $url, needle: '%5C')) {
            return null;
        }

        if ($this->isLocalPath(url: $url)) {
            return $url;
        }

        $request = $this->requestStack->getCurrentRequest();
        if (!$request) {
            return null;
        }

        // FILTER_VALIDATE_URL requires ASCII. Keep the original destination and existing escapes intact.
        $asciiUrl = preg_replace_callback(
            pattern: '/[^\x00-\x7F]+/u',
            callback: static fn (array $match): string => rawurlencode(string: $match[0]),
            subject: $url
        );
        if (null === $asciiUrl || !filter_var(value: $asciiUrl, filter: \FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url(url: $asciiUrl);
        if (!$parts || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $this->isSameOrigin(request: $request, parts: $parts) ? $url : null;
    }

    /** @param array{scheme: string, host: string, port?: int, path?: string, query?: string, fragment?: string} $parts */
    private function isSameOrigin(Request $request, array $parts): bool
    {
        $scheme = strtolower(string: $parts['scheme']);
        $host = strtolower(string: $parts['host']);
        $urlPort = $parts['port'] ?? $this->defaultPort(scheme: $scheme);

        return $scheme === $request->getScheme()
            && $host === $request->getHost()
            && $urlPort === $request->getPort();
    }

    private function isLocalPath(string $url): bool
    {
        if (!str_starts_with(haystack: $url, needle: '/')) {
            return false;
        }

        return !str_starts_with(haystack: rawurldecode(string: $url), needle: '//');
    }

    private function defaultPort(string $scheme): ?int
    {
        return match ($scheme) {
            'http' => 80,
            'https' => 443,
            default => null,
        };
    }
}
