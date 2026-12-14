<?php

namespace Capco\Tests\Manager;

use Capco\AppBundle\Manager\MediaManager;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public byte-formatting results and MIME acceptance or rejection with local inputs.
 */
class MediaManagerTest extends TestCase
{
    /**
     * @dataProvider formatBytesProvider
     */
    public function testFormatBytes(int $bytes, string $expected): void
    {
        $actual = MediaManager::formatBytes(bytes: $bytes);

        self::assertEquals($expected, $actual);
    }

    public function formatBytesProvider(): \Generator
    {
        yield [1, '1.0 O'];

        yield [2000, '2.0 Ko'];

        yield [2000000, '1.9 Mo'];

        yield [500000000, '476.8 Mo'];

        yield [50000000000, '46.6 Go'];

        yield [5000000000000, '4.5 To'];
    }

    public function testAssertMimeTypeIsAllowedRejectsSvgMimeType(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('INVALID_FILE_TYPE');

        MediaManager::assertMimeTypeIsAllowed(mimeType: 'image/svg+xml');
    }

    public function testAssertMimeTypeIsAllowedRejectsUnknownMimeType(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('INVALID_FILE_TYPE');

        MediaManager::assertMimeTypeIsAllowed(mimeType: 'application/x-unknown');
    }

    public function testAssertMimeTypeIsAllowedAcceptsAllowedMimeType(): void
    {
        MediaManager::assertMimeTypeIsAllowed(mimeType: 'image/png');

        self::addToAssertionCount(1);
    }
}
