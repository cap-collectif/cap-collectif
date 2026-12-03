<?php

namespace CapcoTests\UnitTests;

use Capco\UserBundle\Util\TokenGenerator;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks the public token format and distinct generated values without mocking randomness.
 */
final class TokenGeneratorTest extends TestCase
{
    public function testItGeneratesDistinctUrlSafeTokens(): void
    {
        $generator = new TokenGenerator();

        $firstToken = $generator->generateToken();
        $secondToken = $generator->generateToken();

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $firstToken);
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $secondToken);
        self::assertNotSame($firstToken, $secondToken);
    }
}
