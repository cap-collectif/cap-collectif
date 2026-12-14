<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\MenuItem;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Validator\Constraints\Url;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class MenuItemUrlGenerator
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly ValidatorInterface $validator
    ) {}

    public function generate(MenuItem $item, string $locale): string
    {
        if ($item->getPage()) {
            $slug = $item->getPage()->getSlug(locale: $locale, fallbackToDefault: true);
            if (!$slug) {
                return '';
            }

            return $this->router->generate(name: 'app_page_show', parameters: [
                'slug' => $slug,
                '_locale' => $locale,
            ]);
        }
        $url = $item->getLink(locale: $locale, fallbackToDefault: true) ?? '';
        if ('/' === $url) {
            return $this->router->generate(name: 'app_homepage', parameters: ['_locale' => $locale]);
        }
        if ('' === $url) {
            return '';
        }

        $constraint = new Url(options: [
            'message' => 'not_valid_url',
            'payload' => ['severity' => 'warning'],
        ]);
        $errorList = $this->validator->validate(value: $url, constraints: $constraint);

        if (0 === \count(value: $errorList)) {
            return $url;
        }

        $pathLength = strcspn(string: $url, characters: '?#');
        $path = substr(string: $url, offset: 0, length: $pathLength);
        $suffix = substr(string: $url, offset: $pathLength);
        $routeMatch = $this->router->match(pathinfo: '/' . ltrim(string: $path, characters: '/'));
        $routeParams = $this->getUrlParams(routeMatch: $routeMatch);

        if ('capco_app_cms' === $routeMatch['_route']) {
            $route = $this->router->generate(
                name: 'capco_app_cms',
                parameters: array_merge(['url' => $path], $routeParams)
            );
        } else {
            $route = $this->router->generate(
                name: $routeMatch['_route'],
                parameters: array_merge(['_locale' => $locale], $routeParams)
            );
        }

        if (str_starts_with(haystack: $suffix, needle: '?') && str_contains(haystack: (string) $route, needle: '?')) {
            $suffix = '&' . substr(string: $suffix, offset: 1);
        }

        return $route . $suffix;
    }

    /**
     * @param array<string, mixed> $routeMatch
     *
     * @return array<string, mixed>
     */
    private function getUrlParams(array $routeMatch): array
    {
        return array_filter(
            array: $routeMatch,
            callback: fn ($value) => '_' !== $value[0],
            mode: \ARRAY_FILTER_USE_KEY
        );
    }
}
