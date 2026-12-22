<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\UserBundle\Security\Http\RedirectUrlSanitizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks redirect decisions against a real request without shared state.
 */
final class RedirectUrlSanitizerTest extends TestCase
{
    /** @dataProvider destinations */
    public function testRedirectDecision(string $url, ?string $expected, string $origin = 'https://capco.test'): void
    {
        $stack = new RequestStack();
        $stack->push(request: Request::create(uri: $origin . '/'));
        $sanitizer = new RedirectUrlSanitizer(requestStack: $stack);

        self::assertSame($expected, $sanitizer->sanitize(url: $url));
    }

    /** @return iterable<string, array{string, ?string, 2?: string}> */
    public static function destinations(): iterable
    {
        yield 'local path with query and fragment' => ['/legal?lang=fr#Details', '/legal?lang=fr#Details'];

        yield 'international path' => ['https://capco.test/actualités', 'https://capco.test/actualités'];

        yield 'international query' => ['https://capco.test/themes?q=été', 'https://capco.test/themes?q=été'];

        yield 'international fragment' => ['https://capco.test/themes#été', 'https://capco.test/themes#été'];

        yield 'already encoded query' => ['https://capco.test/themes?q=%C3%A9t%C3%A9', 'https://capco.test/themes?q=%C3%A9t%C3%A9'];

        yield 'external international destination' => ['https://example.test/actualités', null];

        yield 'mixed case host' => ['https://Capco.Test/Legal', 'https://Capco.Test/Legal'];

        yield 'mixed case scheme' => ['HTTPS://capco.test/legal', 'HTTPS://capco.test/legal'];

        yield 'explicit default port' => ['https://capco.test:443/legal', 'https://capco.test:443/legal'];

        yield 'different port' => ['https://capco.test:8443/legal', null];

        yield 'custom port' => ['https://capco.test:8443/legal', 'https://capco.test:8443/legal', 'https://capco.test:8443'];

        yield 'missing custom port' => ['https://capco.test/legal', null, 'https://capco.test:8443'];

        yield 'host suffix' => ['https://capco.test.other.test/', null];

        yield 'user information' => ['https://user@capco.test/', null];

        yield 'encoded slash' => ['/%2Fother.test/legal', null];

        yield 'unescaped space' => ['/legal notice', null];

        yield 'malformed URL' => ['https:/capco.test', null];

        yield 'different scheme' => ['http://capco.test/legal', null];

        yield 'external host' => ['https://example.test/legal', null];

        yield 'protocol relative' => ['//example.test/legal', null];

        foreach (['local' => '', 'same origin' => 'https://capco.test'] as $label => $origin) {
            yield "{$label} backslash" => [$origin . '/legal\details', null];

            yield "{$label} encoded backslash" => [$origin . '/legal%5Cdetails', null];

            yield "{$label} encoded backslash in query" => [$origin . '/themes?q=A%5cB', null];

            yield "{$label} encoded backslash in fragment" => [$origin . '/themes#A%5CB', null];

            $destination = $origin . '/themes?q=%5Bété%5D#détails';

            yield "{$label} other escapes" => [$destination, $destination];
        }

        yield 'tab' => ["/le\tgal", null];

        yield 'line feed' => ["/le\ngal", null];

        yield 'carriage return' => ["/le\rgal", null];

        yield 'null byte' => ["/le\0gal", null];

        yield 'delete' => ["/le\x7Fgal", null];
    }
}
