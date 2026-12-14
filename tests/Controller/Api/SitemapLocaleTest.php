<?php

declare(strict_types=1);

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Entity\Project;
use Capco\Tests\IdentityWebTestCase;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @internal
 */
final class SitemapLocaleTest extends IdentityWebTestCase
{
    public static function featureFlagOverrides(): array
    {
        return [...parent::featureFlagOverrides(), 'multilangue' => true];
    }

    /** @dataProvider languages */
    public function testSitemapOnlyIncludesProjectsInCurrentLanguageOrWithoutLanguage(string $locale): void
    {
        $localeRepository = $this->em->getRepository(Locale::class);
        $french = $localeRepository->findOneBy(criteria: ['code' => 'fr-FR']);
        $english = $localeRepository->findOneBy(criteria: ['code' => 'en-GB']);
        self::assertNotNull($french);
        self::assertNotNull($english);
        $english->enable()->publish();

        $projects = array_values(array: array_filter(
            array: $this->em->getRepository(Project::class)->findPublicNonArchivedWithSteps(),
            callback: static fn (Project $project): bool => $project->getFirstStep()?->getEnabled() ?? false
        ));
        self::assertGreaterThanOrEqual(3, \count(value: $projects));
        [$frenchProject, $englishProject, $unlocalizedProject] = $projects;
        $frenchProject->setLocale(locale: $french);
        $englishProject->setLocale(locale: $english);
        $unlocalizedProject->setLocale(locale: null);
        $this->em->flush();

        $included = 'en-GB' === $locale ? $englishProject : $frenchProject;
        $excluded = 'en-GB' === $locale ? $frenchProject : $englishProject;
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'locale', value: $locale, expires: null, path: '/', domain: 'capco.test', secure: true));
        $sitemap = $this->graphql(query: '{ sitemap { homeUrl projects { url } } }')['sitemap'];
        self::assertSame('en-GB' === $locale ? '/en/' : '/', $sitemap['homeUrl']);
        $urls = array_column(array: $sitemap['projects'], column_key: 'url');
        $transform = static fn (string $url): string => (string) parse_url(url: $url, component: \PHP_URL_PATH);

        $paths = [];

        foreach ($urls as $key => $url) {
            $paths[$key] = $transform(url: $url);
        }
        $prefix = 'en-GB' === $locale ? '/en/project/' : '/project/';
        self::assertContains($prefix . $included->getSlug(), $paths);
        self::assertContains($prefix . $unlocalizedProject->getSlug(), $paths);
        self::assertNotContains($prefix . $excluded->getSlug(), $paths);
    }

    /** @return array<string, array{string}> */
    public static function languages(): array
    {
        return ['French' => ['fr-FR'], 'English' => ['en-GB']];
    }
}
