<?php

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Entity\OfficialResponseAuthor;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\AppBundle\GraphQL\Resolver\User\ContributorNameResolver;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Twig\AuthorExtension;
use Capco\AppBundle\Twig\AuthorRuntime;
use Capco\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks author presentation and Twig avatar properties with real entities and routing; feature flags, template labels and React rendering are simulated at their boundaries.
 */
final class AuthorProfileTest extends TestCase
{
    public function testAuthorLinksExposeNullableProfileFields(): void
    {
        $projectAuthor = new ProjectAuthor();
        $responseAuthor = new OfficialResponseAuthor();
        self::assertNull($projectAuthor->getSlug());
        self::assertNull($projectAuthor->getUsername());
        self::assertNull($responseAuthor->getUsername());

        $user = (new User())->setUsername(username: 'Alex')->setSlug(slug: 'alex');
        $projectAuthor->setAuthor(author: $user);
        $responseAuthor->setAuthor(author: $user);
        self::assertSame('alex', $projectAuthor->getSlug());
        self::assertSame('Alex', $projectAuthor->getUsername());
        self::assertSame('Alex', $responseAuthor->getUsername());
    }

    /** @dataProvider userProfiles */
    public function testUserProfilePresentation(
        string $name,
        string $locale,
        bool $anonymized,
        bool $deleted,
        bool $profilesEnabled,
        bool $private,
        string $expectedName,
        ?string $expectedUrl
    ): void {
        $user = (new User())->setId(id: 'alice-id')->setUsername(username: $name)->setSlug(slug: 'alice');
        if ($anonymized) {
            $user->setAnonymizedAt(anonymizedAt: new \DateTime(datetime: '2026-10-20'));
        }
        if ($deleted) {
            $user->setDeletedAccountAt(date: new \DateTime(datetime: '2026-10-20'));
        }

        $profile = $this->runtime(profilesEnabled: $profilesEnabled, locale: $locale)->getProfile(author: $user, private: $private);

        self::assertSame(['name' => $expectedName, 'url' => $expectedUrl, 'globalId' => 'VXNlcjphbGljZS1pZA=='], $profile);
        $this->assertThumbnail(author: $user, profilesEnabled: $profilesEnabled, private: $private, locale: $locale, expectedName: $private ? 'global.anonymous' : $expectedName, expectedUrl: $expectedUrl);
    }

    /** @return iterable<string, array{string, string, bool, bool, bool, bool, string, ?string}> */
    public static function userProfiles(): iterable
    {
        yield 'active profile' => ['Alice', 'fr-FR', false, false, true, false, 'Alice', '/profile/alice'];

        yield 'anonymized in French' => ['global.user.anonymized', 'fr-FR', true, false, true, false, 'Profil anonymisé', null];

        yield 'anonymized in English' => ['global.user.anonymized', 'en-GB', true, false, true, false, 'Anonymized profile', null];

        yield 'deleted account' => ['global.user.anonymized', 'fr-FR', false, true, true, false, 'Profil anonymisé', null];

        yield 'both timestamps' => ['global.user.anonymized', 'fr-FR', true, true, true, false, 'Profil anonymisé', null];

        yield 'status does not depend on name' => ['Alice', 'fr-FR', true, false, true, false, 'Profil anonymisé', null];

        yield 'profiles disabled' => ['Alice', 'fr-FR', false, false, false, false, 'Alice', null];

        yield 'private author' => ['Alice', 'fr-FR', false, false, true, true, 'Alice', null];

        yield 'username matching another translation' => ['deleted-user', 'fr-FR', false, false, true, false, 'deleted-user', '/profile/alice'];

        yield 'name does not determine status' => ['global.user.anonymized', 'fr-FR', false, false, true, false, 'global.user.anonymized', '/profile/alice'];
    }

    /** @dataProvider organizationProfiles */
    public function testOrganizationProfilePresentation(bool $profilesEnabled, bool $private, ?string $expectedUrl): void
    {
        $organization = new Organization();
        $organization->setId(id: 'collective-id');
        $organization->setTitle(title: 'global.user.anonymized');
        $organization->setSlug(slug: 'collective');

        $profile = $this->runtime(profilesEnabled: $profilesEnabled)->getProfile(author: $organization, private: $private);

        self::assertSame(['name' => 'global.user.anonymized', 'url' => $expectedUrl, 'globalId' => 'T3JnYW5pemF0aW9uOmNvbGxlY3RpdmUtaWQ='], $profile);
        $this->assertThumbnail(author: $organization, profilesEnabled: $profilesEnabled, private: $private, locale: 'fr-FR', expectedName: $private ? 'global.anonymous' : 'global.user.anonymized', expectedUrl: $expectedUrl);
    }

    /** @return iterable<string, array{bool, bool, ?string}> */
    public static function organizationProfiles(): iterable
    {
        yield 'organization route' => [true, false, '/organization/collective'];

        yield 'profiles disabled' => [false, false, null];

        yield 'private organization' => [true, true, null];
    }

    public function testMissingAuthorHasNoNameOrLink(): void
    {
        self::assertSame(['name' => null, 'url' => null, 'globalId' => null], $this->runtime()->getProfile(author: null));
    }

    public function testOrganizationAvatarReceivesAnOrganizationId(): void
    {
        $organization = new Organization();
        $organization->setId(id: 'collective-id')->setTitle(title: 'Collective')->setSlug(slug: 'collective');
        $runtime = $this->runtime();
        $twig = new Environment(loader: new FilesystemLoader(paths: __DIR__ . '/../../src/Capco/UserBundle/Resources/views'));
        $twig->addExtension(extension: new AuthorExtension());
        $twig->addRuntimeLoader(loader: new FactoryRuntimeLoader(map: [AuthorRuntime::class => static fn () => $runtime]));
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $message): string => $message));
        $twig->addFunction(function: new TwigFunction(name: 'react_render_component', callable: static fn (string $component, array $options): string => json_encode(value: $options['props'], flags: \JSON_THROW_ON_ERROR), options: ['is_safe' => ['html']]));

        $html = $twig->render(name: 'Avatar/avatar.html.twig', context: ['user' => $organization]);

        self::assertStringContainsString('"userId":"T3JnYW5pemF0aW9uOmNvbGxlY3RpdmUtaWQ="', $html);
    }

    private function assertThumbnail(Organization|User $author, bool $profilesEnabled, bool $private, string $locale, string $expectedName, ?string $expectedUrl): void
    {
        $loader = new FilesystemLoader(paths: __DIR__ . '/../../src/Capco/AppBundle/Resources/views');
        $loader->addPath(path: __DIR__ . '/../../src/Capco/UserBundle/Resources/views', namespace: 'CapcoUser');
        $twig = new Environment(loader: $loader);
        $runtime = $this->runtime(profilesEnabled: $profilesEnabled, locale: $locale);
        $twig->addExtension(extension: new AuthorExtension());
        $twig->addRuntimeLoader(loader: new FactoryRuntimeLoader(map: [AuthorRuntime::class => static fn () => $runtime]));
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $message): string => $message));
        $twig->addFunction(function: new TwigFunction(name: 'react_render_component', callable: static fn (): string => '<img alt="" />', options: ['is_safe' => ['html']]));

        $html = $twig->render(name: 'Default/user_thumbnail.html.twig', context: [
            'user' => $author,
            'private' => $private,
            'col' => 4,
            'contributions' => 2,
            'votes' => 1,
        ]);
        $crawler = new Crawler(node: $html);

        self::assertSame($expectedName, $crawler->filter(selector: 'p')->text());
        self::assertCount(null === $expectedUrl ? 0 : 2, $crawler->filter(selector: 'a'));
        foreach ($crawler->filter(selector: 'a') as $link) {
            self::assertSame($expectedUrl, $link->getAttribute('href'));
        }
    }

    private function runtime(bool $profilesEnabled = true, string $locale = 'fr-FR'): AuthorRuntime
    {
        $translator = new Translator(locale: $locale);
        $translator->addLoader(format: 'array', loader: new ArrayLoader());
        $translator->addResource(format: 'array', resource: [
            'global.user.anonymized' => 'Profil anonymisé',
            'deleted-user' => 'Utilisateur supprimé',
        ], locale: 'fr-FR', domain: 'CapcoAppBundle');
        $translator->addResource(format: 'array', resource: [
            'global.user.anonymized' => 'Anonymized profile',
        ], locale: 'en-GB', domain: 'CapcoAppBundle');

        $routes = new RouteCollection();
        $routes->add(name: 'capco_user_profile_show_all', route: new Route(path: '/profile/{slug}'));
        $routes->add(name: 'capco_organization_profile_show_all', route: new Route(path: '/organization/{slug}'));
        $router = new UrlGenerator(routes: $routes, context: new RequestContext());
        $toggleManager = $this->createStub(Manager::class);
        $toggleManager->method('isActive')->willReturn($profilesEnabled);

        return new AuthorRuntime(nameResolver: new ContributorNameResolver(translator: $translator), router: $router, toggleManager: $toggleManager);
    }
}
