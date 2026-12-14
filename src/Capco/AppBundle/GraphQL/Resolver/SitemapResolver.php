<?php

namespace Capco\AppBundle\GraphQL\Resolver;

use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Service\HtmlSitemapProjectsProvider;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Twig\FooterRuntime;
use Capco\AppBundle\Twig\NavigationRuntime;
use Capco\AppBundle\Twig\SiteColorRuntime;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

class SitemapResolver implements QueryInterface
{
    public function __construct(
        private readonly HtmlSitemapProjectsProvider $projects,
        private readonly NavigationRuntime $navigation,
        private readonly FooterRuntime $footer,
        private readonly SiteColorRuntime $colors,
        private readonly RequestStack $requests,
        private readonly RouterInterface $router,
        private readonly Manager $manager,
        private readonly RoleHierarchyInterface $hierarchy,
    ) {}

    /** @return array<string, mixed> */
    public function __invoke(?User $viewer): array
    {
        if ($this->manager->isActive(name: Manager::shield_mode) && (
            !$viewer || (
                $this->manager->isActive(name: Manager::shield_authorization_controls)
                && $this->manager->isActive(name: Manager::shield_authorized_users_only)
                && !\in_array(needle: UserRole::ROLE_SHIELD_AUTHORIZED_USER, haystack: $this->hierarchy->getReachableRoleNames(roles: $viewer->getRoles()), strict: true)
            )
        )) {
            throw new AccessDeniedHttpException();
        }

        $locale = $this->requests->getCurrentRequest()->getLocale();
        $homeUrl = $this->router->generate(name: 'app_homepage', parameters: ['_locale' => $locale]);
        $sitemapUrl = $this->router->generate(name: 'app_sitemap_html', parameters: ['_locale' => $locale]);

        return [
            'projects' => $this->projects->getProjects(locale: $locale),
            'headerItems' => $this->navigation->getHeaders(currentUrl: $sitemapUrl, useCache: false),
            'footerLinks' => $this->footer->getFooterLinks(),
            'footerLegals' => $this->footer->getLegalsPages(useCache: false),
            'homeUrl' => $homeUrl,
            'sitemapUrl' => $sitemapUrl,
            'legalUrls' => [
                'cookies' => $this->router->generate(name: 'app_cookies', parameters: ['_locale' => $locale]),
                'privacy' => $this->router->generate(name: 'app_privacy', parameters: ['_locale' => $locale]),
                'legal' => $this->router->generate(name: 'app_legal', parameters: ['_locale' => $locale]),
            ],
            'linkColor' => $this->colors->getSiteColorValue(key: 'color.link.default'),
            'linkHoverColor' => $this->colors->getSiteColorValue(key: 'color.link.hover'),
        ];
    }
}
