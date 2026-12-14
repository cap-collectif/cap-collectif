<?php

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\MenuItem;
use Capco\AppBundle\GraphQL\Resolver\Locale\GraphQLLocaleResolver;
use Capco\AppBundle\GraphQL\Resolver\MenuItemLinkResolver;
use Capco\AppBundle\Manager\MenuItemResolver;
use Capco\AppBundle\Repository\MenuItemRepository;
use Capco\AppBundle\Service\MenuItemUrlGenerator;
use Capco\AppBundle\Toggle\Manager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Validator\Validation;

/**
 * @internal
 *
 * @coversNothing
 */
final class MenuItemUrlTest extends TestCase
{
    /**
     * @dataProvider menuUrlProvider
     */
    public function testTwigMenuPreservesUrlComponents(string $link, string $expected): void
    {
        $request = new Request();
        $request->setLocale(locale: 'fr-FR');
        $item = (new MenuItem())->setLink(link: $link);
        $resolver = new MenuItemResolver(
            repository: $this->createStub(MenuItemRepository::class),
            toggleManager: $this->createStub(Manager::class),
            urlGenerator: new MenuItemUrlGenerator(router: $this->createRouter(), validator: Validation::createValidator()),
            cache: $this->createStub(RedisCache::class),
            requestStack: new RequestStack()
        );

        self::assertSame($expected, $resolver->getMenuUrl(item: $item, request: $request));
    }

    /**
     * @dataProvider menuUrlProvider
     */
    public function testGraphQLMenuPreservesUrlComponents(string $link, string $expected): void
    {
        $request = new Request();
        $request->setLocale(locale: 'fr-FR');
        $requestStack = new RequestStack();
        $requestStack->push(request: $request);
        $localeResolver = $this->createStub(GraphQLLocaleResolver::class);
        $localeResolver->method('resolveFromRequest')->willReturn('fr-FR');
        $item = (new MenuItem())->setLink(link: $link);
        $resolver = new MenuItemLinkResolver(
            urlGenerator: new MenuItemUrlGenerator(router: $this->createRouter(), validator: Validation::createValidator()),
            localeResolver: $localeResolver
        );

        self::assertSame($expected, $resolver(item: $item, requestStack: $requestStack));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function menuUrlProvider(): array
    {
        return [
            'theme filter' => ['projects?theme=theme1', '/projects?theme=theme1'],
            'type filter' => ['projects?type=1', '/projects?type=1'],
            'multiple filters' => ['projects?theme=theme1&type=1', '/projects?theme=theme1&type=1'],
            'encoded values and repeated keys' => ['projects?q=a%26b&q=c+d', '/projects?q=a%26b&q=c+d'],
            'fragment' => ['projects#list', '/projects#list'],
            'query and fragment' => ['projects?theme=theme1#list', '/projects?theme=theme1#list'],
            'leading slash' => ['/projects?theme=theme1', '/projects?theme=theme1'],
            'CMS fallback' => ['custom-page?type=1#content', '/custom-page?type=1#content'],
            'plain relative link' => ['projects', '/projects'],
            'homepage' => ['/', '/'],
            'homepage query' => ['/?type=1', '/?type=1'],
            'absolute link' => ['https://example.org/projects?type=1#list', 'https://example.org/projects?type=1#list'],
            'empty link' => ['', ''],
        ];
    }

    private function createRouter(): RouterInterface
    {
        $routes = new RouteCollection();
        $routes->add(name: 'app_homepage', route: new Route(path: '/', defaults: ['_locale' => 'fr-FR']));
        $routes->add(name: 'app_project', route: new Route(path: '/projects', defaults: ['_locale' => 'fr-FR']));
        $routes->add(name: 'capco_app_cms', route: new Route(path: '/{url}', defaults: [], requirements: ['url' => '.*']));
        $context = new RequestContext();
        $matcher = new UrlMatcher(routes: $routes, context: $context);
        $generator = new UrlGenerator(routes: $routes, context: $context);
        $router = $this->createStub(RouterInterface::class);
        $router->method('match')->willReturnCallback($matcher->match(...));
        $router->method('generate')->willReturnCallback($generator->generate(...));

        return $router;
    }
}
