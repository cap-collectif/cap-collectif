<?php

namespace Capco\Tests\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks directory preservation and restoration of real export files after a failed scenario.
 */
final class ExportOutputIsolationTest extends TestCase
{
    use ExportOutputIsolationTrait;

    public function testItRestoresFilesAfterFailureWithoutReplacingTheOutputDirectory(): void
    {
        $directory = sys_get_temp_dir() . '/export-isolation-' . bin2hex(random_bytes(8));
        $filesystem = new Filesystem();
        $filesystem->mkdir($directory . '/nested');
        $filesystem->dumpFile($directory . '/nested/original.csv', 'original export');
        $filesystem->dumpFile($directory . '/.hidden', 'hidden export');
        $filesystem->symlink('nested/original.csv', $directory . '/linked.csv');
        $originalInode = fileinode($directory);

        try {
            try {
                $this->isolateExportDirectory($directory);
                clearstatcache();
                self::assertSame($originalInode, fileinode($directory), 'The output directory may be a Docker mount and must stay in place.');
                $entries = scandir($directory);
                self::assertIsArray($entries);
                self::assertSame([], array_values(array_diff($entries, ['.', '..'])));
                $filesystem->dumpFile($directory . '/generated.csv', 'scenario export');

                throw new \DomainException('Failed export scenario');
            } finally {
                $this->restoreExportDirectory();
            }
        } catch (\DomainException $exception) {
            self::assertSame('Failed export scenario', $exception->getMessage());
        } finally {
            try {
                self::assertSame('original export', file_get_contents($directory . '/nested/original.csv'));
                self::assertSame('hidden export', file_get_contents($directory . '/.hidden'));
                self::assertSame('nested/original.csv', readlink($directory . '/linked.csv'));
                self::assertFileDoesNotExist($directory . '/generated.csv');
            } finally {
                $filesystem->remove($directory);
            }
        }
    }
}
