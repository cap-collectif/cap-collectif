<?php

namespace Capco\Tests\GraphQL\Type;

use Capco\AppBundle\GraphQL\Type\EmailType;
use GraphQL\Error\Error;
use GraphQL\Language\Parser;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks scalar input and output coercion with real values and named data-provider cases.
 */
class EmailTypeTest extends TestCase
{
    /**
     * @dataProvider emails
     */
    public function testPreservesEmailCoercion(string $value, string $expected): void
    {
        $type = new EmailType();

        self::assertSame($expected, $type->serialize(value: $value));
        self::assertSame($expected, $type->parseValue(value: $value));
        self::assertSame($expected, $type->parseLiteral(valueNode: Parser::parseValue(source: json_encode(value: $value, flags: \JSON_THROW_ON_ERROR))));
    }

    /** @return array<string, array{string, string}> */
    public static function emails(): array
    {
        return [
            'valid' => ['user@example.com', 'user@example.com'],
            'unicode' => ['Cécile.péon@laposte.net', 'Cécile.péon@laposte.net'],
            'invalid' => ['not an email', 'INVALID_EMAIL'],
            'blank' => ['', ''],
        ];
    }

    public function testRejectsNonStringVariables(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Email cannot represent a non string value: 42');

        (new EmailType())->parseValue(value: 42);
    }
}
