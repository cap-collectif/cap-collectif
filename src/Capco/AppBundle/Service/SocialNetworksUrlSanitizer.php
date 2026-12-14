<?php

namespace Capco\AppBundle\Service;

class SocialNetworksUrlSanitizer
{
    /**
     * @param array{'linkedInUrl'?: string, 'facebookUrl'?: string, 'twitterUrl'?: string, 'instagramUrl'?: string} $row
     *
     * @return array{'linkedInUrl'?: string, 'facebookUrl'?: string, 'twitterUrl'?: string, 'instagramUrl'?: string}
     */
    public function sanitize(array $row): array
    {
        $keyDomainsMapping = [
            'linkedInUrl' => ['linkedin.com'],
            'facebookUrl' => ['facebook.com'],
            'twitterUrl' => ['twitter.com', 'x.com'],
            'instagramUrl' => ['instagram.com'],
        ];

        foreach ($keyDomainsMapping as $key => $domains) {
            $value = $row[$key] ?? null;

            if (!$value) {
                continue;
            }

            foreach ($domains as $domain) {
                if (!str_contains(haystack: $value, needle: $domain)) {
                    continue;
                }

                $value = trim(string: $value);
                $value = $this->replaceAccents(value: $value);
                $value = $this->replaceTypos(value: $value);
                $value = $this->replaceQueryParams(value: $value);
                $urlPath = $this->getUrlPath(domain: $domain, value: $value);

                $sanitizedUrl = "https://{$domain}{$urlPath}";

                if ('' === $urlPath || '/' === $urlPath) {
                    $row[$key] = '';
                } else {
                    $row[$key] = $sanitizedUrl;
                }
            }
        }

        return $row;
    }

    private function replaceAccents(string $value): string
    {
        return \Transliterator::create(id: 'NFD; [:Nonspacing Mark:] Remove; NFC')
            ->transliterate(string: $value) ?: '';
    }

    private function replaceTypos(string $value): string
    {
        $typoReplacements = [
            '.com//' => '.com/',
        ];

        foreach ($typoReplacements as $search => $replace) {
            $value = str_replace(search: $search, replace: $replace, subject: $value);
        }

        return $value;
    }

    private function replaceQueryParams(string $value): string
    {
        $queryParamRegex = '/(.*)(\?.*$)/';

        return preg_replace(pattern: $queryParamRegex, replacement: '$1', subject: $value);
    }

    private function getUrlPath(string $domain, string $value): string
    {
        $path = explode(separator: $domain, string: $value);

        if ($path) {
            array_shift(array: $path);

            return implode(separator: $domain, array: $path);
        }

        return '';
    }
}
