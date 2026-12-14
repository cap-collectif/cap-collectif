<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\SiteColor\Resolver as SiteColorResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\RuntimeExtensionInterface;

class ParametersRuntime implements RuntimeExtensionInterface
{
    final public const CACHE_KEY = 'site-parameters';

    public function __construct(
        protected Manager $manager,
        protected RedisCache $cache,
        protected RouterInterface $router,
        protected SiteParameterResolver $siteParameterResolver,
        protected TranslatorInterface $translator,
        protected SiteColorResolver $siteColorResolver,
        protected RequestStack $requestStack,
        protected LocaleRepository $localeRepository
    ) {}

    public function getIsFeatureEnabled($flag): bool
    {
        return $this->manager->isActive(name: $flag);
    }

    public function getHasFeatureEnabled($flags): bool
    {
        return $this->manager->hasOneActive(names: $flags);
    }

    public function getFeatures(): array
    {
        return $this->manager->all();
    }

    public function getFeaturesFlagsForRelay(): array
    {
        $flags = $this->manager->all();

        $mappedValues = [];

        foreach (array_keys(array: $flags) as $index => $key) {
            $mappedValues[$index] = ['type' => $key, 'enabled' => $flags[$key]];
        }

        return $mappedValues;
    }

    public static function getCacheKey(string $locale): string
    {
        return self::CACHE_KEY . $locale;
    }

    public function getSiteParameters(): array
    {
        $request = $this->requestStack->getCurrentRequest();
        $defaultLocale = $this->siteParameterResolver->getDefaultLocale();
        $locale = $request ? $request->getLocale() : $defaultLocale;
        $cachedItem = $this->cache->getItem(key: self::getCacheKey(locale: $locale));

        if (!$cachedItem->isHit()) {
            $slug = strtolower(string: $this->translator->trans(id: 'charter', parameters: [], domain: 'CapcoAppBundle'));
            $keys = [
                'login.text.top',
                'login.text.bottom',
                'contact.customcode',
                'contact.metadescription',
                'global.site.organization_name',
                'global.site.communication_from',
                'global.site.fullname',
                'snalytical-tracking-scripts-on-all-pages',
                'ad-scripts-on-all-pages',
                'cookies-list',
                'privacy-policy',
                'charter.body',
                'events.map.country',
                'admin.mail.notifications.receive_address',
            ];

            $exposedParameters = [];
            foreach ($keys as $key) {
                $value = $this->siteParameterResolver->getValue(key: $key, locale: $locale, defaultValue: null);
                $exposedParameters[$key] = $value && '' !== $value ? $value : null;
            }
            $exposedParameters['signin.cgu.name'] = $this->translator->trans(
                id: 'the-charter',
                parameters: [],
                domain: 'CapcoAppBundle'
            );
            $exposedParameters['signin.cgu.link'] = $this->router->generate(name: 'app_page_show', parameters: [
                'slug' => $slug,
            ]);

            // Add colors
            $colors = [
                'color.main_menu.bg',
                'color.main_menu.bg_active',
                'color.main_menu.text',
                'color.main_menu.text_hover',
                'color.main_menu.text_active',
                'color.btn.primary.bg',
                'color.btn.primary.text',
                'color.btn.ghost.base',
                'color.btn.ghost.hover',
                'color.section.bg',
                'color.body.bg',
                'color.votes_bar.bg',
                'color.votes_bar.text',
                'color.votes_bar.border',
                'color.votes_bar.btn.bg',
                'color.votes_bar.btn.text',
                'color.link.default',
                'color.link.hover',
            ];

            foreach ($colors as $color) {
                $value = $this->siteColorResolver->getValue(key: $color);
                $exposedParameters[$color] = $value && '' !== $value ? $value : null;
            }

            $cachedItem->set(value: $exposedParameters)->expiresAfter(time: RedisCache::ONE_MINUTE);
            $this->cache->save(item: $cachedItem);
        }

        return $cachedItem->get();
    }

    public function getAvailableLocales($viewer = null): array
    {
        $isSuperAdmin = $viewer ? $viewer->isSuperAdmin() : false;

        return $this->localeRepository->findPublishedLocales(isSuperAdmin: $isSuperAdmin);
    }
}
