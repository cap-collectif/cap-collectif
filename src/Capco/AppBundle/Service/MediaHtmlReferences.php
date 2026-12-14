<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Repository\MediaRepository;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class MediaHtmlReferences
{
    public function __construct(private readonly MediaRepository $medias, private readonly ParameterBagInterface $parameters) {}

    /** @return list<Media> */
    public function references(string $html, ?string $previousHtml = null): array
    {
        if (!str_contains(haystack: $html, needle: '<')) {
            return [];
        }
        $previousReferences = [];
        if (null !== $previousHtml) {
            foreach ($this->urls(html: $previousHtml) as $reference => $url) {
                $previousReferences[$reference] = ($previousReferences[$reference] ?? 0) + 1;
            }
        }

        $found = [];
        foreach ($this->urls(html: $html) as $reference => $url) {
            if (($previousReferences[$reference] ?? 0) > 0) {
                --$previousReferences[$reference];

                continue;
            }
            foreach ($this->resolve(value: $url) as $media) {
                $found[$media->getId()] = $media;
            }
        }

        return array_values(array: $found);
    }

    public function replace(string $html, Media $original, string $newReference): string
    {
        return $this->map(html: $html, transform: function (string $url) use ($original, $newReference): string {
            foreach ($this->resolve(value: $url) as $media) {
                if ($media->getId() === $original->getId()) {
                    // Conversion copies the source, not its cached thumbnails.
                    $newPath = '/media/' . rawurlencode(string: (string) $original->getContext()) . '/0001/01/' . rawurlencode(string: $newReference);

                    $parts = parse_url(url: $url);

                    // Private copies use the application host so requests carry its session cookies.
                    return $this->parameters->get(name: 'router.request_context.scheme') . '://' . $this->parameters->get(name: 'router.request_context.host') . $newPath
                        . (isset($parts['query']) ? '?' . $parts['query'] : '')
                        . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
                }
            }

            return $url;
        });
    }

    /** @return iterable<string, string> */
    private function urls(string $html): iterable
    {
        if (!str_contains(haystack: $html, needle: '<')) {
            return;
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(use_errors: true);

        try {
            $document->loadHTML(source: '<?xml encoding="UTF-8">' . $html, options: \LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors(use_errors: $previous);
        }
        foreach ((new \DOMXPath(document: $document))->query(expression: '//@src | //@href | //@srcset | //@poster') as $attribute) {
            $urls = 'srcset' === $attribute->nodeName ? preg_split(pattern: '~[\s,]+~', subject: $attribute->nodeValue) : [$attribute->nodeValue];
            foreach ($urls as $url) {
                yield $attribute->ownerElement->tagName . ':' . $attribute->nodeName . ':' . $url => $url;
            }
        }
    }

    /** @return list<Media> */
    private function resolve(string $value): array
    {
        $url = parse_url(url: html_entity_decode(string: trim(string: $value), flags: \ENT_QUOTES | \ENT_HTML5, encoding: 'UTF-8'));
        if (false === $url || isset($url['scheme']) && !\in_array(needle: strtolower(string: $url['scheme']), haystack: ['http', 'https'], strict: true)) {
            return [];
        }
        if (isset($url['host'])) {
            $assets = (string) $this->parameters->get(name: 'assets_host');
            $host = parse_url(url: str_contains(haystack: $assets, needle: '://') ? $assets : 'https://' . $assets, component: \PHP_URL_HOST);
            if (!\in_array(needle: strtolower(string: $url['host']), haystack: [strtolower(string: (string) $this->parameters->get(name: 'router.request_context.host')), strtolower(string: (string) $host)], strict: true)) {
                return [];
            }
        }
        if (!preg_match(pattern: '~^/media/(?:cache/(?:resolve/)?[^/]+/(?:rc/[^/]+/)?)?([^/]+)/0001/01/([^/]+)$~D', subject: rawurldecode(string: $url['path'] ?? ''), matches: $parts)) {
            return [];
        }

        return array_values(array: $this->medias->findBy(criteria: ['context' => $parts[1], 'providerReference' => $parts[2]]));
    }

    /** Keep the original markup; only rewrite URL attributes, never surrounding text. */
    private function map(string $html, callable $transform): string
    {
        return (string) preg_replace_callback(pattern: '~<[a-z](?:[^>\"\x27]|\"[^\"]*\"|\x27[^\x27]*\x27)*>~is', callback: static fn (array $tag): string => (string) preg_replace_callback(
            pattern: '~(\s(?:src|href|poster|srcset)\s*=\s*)(?:"([^"]*)"|\x27([^\x27]*)\x27|([^\s>]+))~i',
            callback: static function (array $attribute) use ($transform): string {
                $value = $attribute[2] ?? '';
                $quote = '"';
                if (str_contains(haystack: $attribute[0], needle: "'") && '' === $value) {
                    $value = $attribute[3] ?? '';
                    $quote = "'";
                } elseif (isset($attribute[4])) {
                    $value = $attribute[4];
                    $quote = '';
                }
                $mapped = (string) preg_replace_callback(pattern: '~[^\s,]+~', callback: static fn (array $token): string => $transform($token[0]), subject: $value);

                return $attribute[1] . $quote . $mapped . $quote;
            },
            subject: $tag[0]
        ), subject: $html);
    }
}
