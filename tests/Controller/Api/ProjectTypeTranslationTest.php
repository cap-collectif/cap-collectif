<?php

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\GraphQL\Resolver\Project\ProjectTypeTitleResolver;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks translated titles and stable slugs for project nodes and type lists through HTTP.
 */
class ProjectTypeTranslationTest extends KernelTestCase
{
    /**
     * @dataProvider endpoints
     */
    public function testProjectTypeTitle(string $path, string $accept, string $expected): void
    {
        // Dev fixture project2 uses projectType2, whose title is global.consultation.
        $data = $this->query(
            $path,
            $accept,
            'query ($id: ID!) { node(id: $id) { ... on Project { type { title slug } } } }',
            ['id' => base64_encode('Project:project2')],
        );

        self::assertSame($expected, $data['node']['type']['title']);
        self::assertSame('consultation', $data['node']['type']['slug']);
    }

    public static function endpoints(): \Generator
    {
        yield 'preview returns a translated title' => ['/graphql', 'application/vnd.cap-collectif.preview+json', 'Consultation'];

        yield 'internal returns a translated title' => ['/graphql/internal', 'application/json', 'Consultation'];

        yield 'dev returns a translated title' => ['/graphql/dev', 'application/json', 'Consultation'];
    }

    /**
     * @dataProvider projectTypeListFilters
     */
    public function testProjectTypeListTitles(bool $onlyUsedByProjects): void
    {
        $data = $this->query(
            '/graphql/internal',
            'application/json',
            'query ($onlyUsedByProjects: Boolean!) { projectTypes(onlyUsedByProjects: $onlyUsedByProjects) { title slug } }',
            ['onlyUsedByProjects' => $onlyUsedByProjects],
        );

        self::assertContains(['title' => 'Consultation', 'slug' => 'consultation'], $data['projectTypes']);
    }

    public static function projectTypeListFilters(): \Generator
    {
        yield 'all project types' => [false];

        yield 'project types used by visible projects' => [true];
    }

    /**
     * @param array<string, bool|string> $variables
     *
     * @return array<string, mixed>
     */
    private function query(string $path, string $accept, string $query, array $variables): array
    {
        self::bootKernel();
        // The test environment disables translations; use the real catalogue for this API contract.
        $translator = new Translator('fr-FR');
        $translator->addLoader('xlf', new XliffFileLoader());
        $translator->addResource('xlf', self::$kernel->getProjectDir() . '/translations/CapcoAppBundle+intl-icu.fr-FR.xlf', 'fr-FR', 'CapcoAppBundle+intl-icu');
        self::getContainer()->set(ProjectTypeTitleResolver::class, new ProjectTypeTitleResolver($translator));

        $request = Request::create($path, 'POST', [], [], [], [
            'HTTP_HOST' => 'capco.test',
            'HTTP_ACCEPT' => $accept,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'query' => $query,
            'variables' => $variables,
        ], \JSON_THROW_ON_ERROR));
        $request->setSession(new Session(new MockArraySessionStorage()));

        $response = self::$kernel->handle($request);
        self::$kernel->terminate($request, $response);
        self::assertSame(200, $response->getStatusCode());
        $body = $response->getContent();
        self::assertIsString($body);
        $content = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('errors', $content);

        return $content['data'];
    }
}
