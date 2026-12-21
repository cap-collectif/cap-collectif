<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Utils\RequestParameter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies parameter precedence with a real HTTP request.
 */
final class RequestParameterTest extends TestCase
{
    public function testLookupPreservesExplicitNullsArraysAndFallbacks(): void
    {
        $request = new Request(
            query: ['id' => 'query', 'items' => ['a', 'b']],
            request: ['id' => 'body', 'items' => ['c'], 'active' => false],
            attributes: ['id' => null]
        );

        self::assertNull(RequestParameter::get(request: $request, key: 'id', default: 'fallback'));
        self::assertSame(['a', 'b'], RequestParameter::get(request: $request, key: 'items'));
        self::assertFalse(RequestParameter::get(request: $request, key: 'active', default: true));
        self::assertSame('fallback', RequestParameter::get(request: $request, key: 'missing', default: 'fallback'));
    }
}
