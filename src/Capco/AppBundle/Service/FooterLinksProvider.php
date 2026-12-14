<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\MenuItem;
use Capco\AppBundle\Manager\MenuItemResolver;
use Capco\AppBundle\Repository\MenuItemRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class FooterLinksProvider
{
    public function __construct(
        private readonly MenuItemRepository $menuItemRepository,
        private readonly MenuItemResolver $menuItemResolver,
        private readonly RouterInterface $router,
        private readonly TranslatorInterface $translator,
    ) {}

    /** @return array<array{name: string, url: string, isExternalLink: bool}> */
    public function getLinks(Request $request, string $locale): array
    {
        $sitemapUrl = $this->router->generate(name: 'app_sitemap_html', parameters: ['_locale' => $request->getLocale()]);
        $links = [];

        foreach ($this->menuItemRepository->getPublishedFooterPages() as $menuItem) {
            $name = $this->getTitle(menuItem: $menuItem, locale: $locale);
            $url = $this->menuItemResolver->getMenuUrl(item: $menuItem, request: $request);
            if ('' === trim(string: $name) || $this->isSitemapUrl(url: $url, sitemapUrl: $sitemapUrl, request: $request)) {
                continue;
            }
            $links[] = ['name' => $name, 'url' => $url, 'isExternalLink' => $menuItem->isExternalLink()];
        }

        $links[] = [
            'name' => $this->translator->trans(id: 'sitemap.title', parameters: [], domain: 'CapcoAppBundle', locale: $request->getLocale()),
            'url' => $sitemapUrl,
            'isExternalLink' => false,
        ];

        return $links;
    }

    private function getTitle(MenuItem $menuItem, string $locale): string
    {
        $title = $menuItem->getTitle(locale: $locale, fallbackToDefault: true);
        if (\is_string(value: $title) && '' !== trim(string: $title)) {
            return $title;
        }

        if ($menuItem->getPage()) {
            $title = $menuItem->getPage()->getTitle(locale: $locale);
            if (\is_string(value: $title) && '' !== trim(string: $title)) {
                return $title;
            }
        }

        return '';
    }

    private function isSitemapUrl(string $url, string $sitemapUrl, Request $request): bool
    {
        $parts = parse_url(url: $url);
        if (false === $parts || ($parts['path'] ?? '') !== $sitemapUrl) {
            return false;
        }
        if (!isset($parts['host'])) {
            return !isset($parts['scheme']);
        }

        $scheme = strtolower(string: $parts['scheme'] ?? $request->getScheme());
        $port = $parts['port'] ?? ('https' === $scheme ? 443 : 80);

        return $scheme === $request->getScheme()
            && strtolower(string: $parts['host']) === strtolower(string: $request->getHost())
            && $port === $request->getPort();
    }
}
