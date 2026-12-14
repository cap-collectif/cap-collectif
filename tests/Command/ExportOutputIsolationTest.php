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
        $directory = sys_get_temp_dir() . '/export-isolation-' . bin2hex(string: random_bytes(length: 8));
        $filesystem = new Filesystem();
        $filesystem->mkdir(dirs: $directory . '/nested');
        $filesystem->dumpFile(filename: $directory . '/nested/original.csv', content: 'original export');
        $filesystem->dumpFile(filename: $directory . '/.hidden', content: 'hidden export');
        $filesystem->symlink(originDir: 'nested/original.csv', targetDir: $directory . '/linked.csv');
        $originalInode = fileinode(filename: $directory);

        try {
            try {
                $this->isolateExportDirectory(directory: $directory);
                clearstatcache();
                self::assertSame($originalInode, fileinode(filename: $directory), 'The output directory may be a Docker mount and must stay in place.');
                $entries = scandir(directory: $directory);
                self::assertIsArray($entries);
                self::assertSame([], array_values(array: array_diff($entries, ['.', '..'])));
                $filesystem->dumpFile(filename: $directory . '/generated.csv', content: 'scenario export');

                throw new \DomainException(message: 'Failed export scenario');
            } finally {
                $this->restoreExportDirectory();
            }
        } catch (\DomainException $exception) {
            self::assertSame('Failed export scenario', $exception->getMessage());
        } finally {
            try {
                self::assertSame('original export', file_get_contents(filename: $directory . '/nested/original.csv'));
                self::assertSame('hidden export', file_get_contents(filename: $directory . '/.hidden'));
                self::assertSame('nested/original.csv', readlink(path: $directory . '/linked.csv'));
                self::assertFileDoesNotExist($directory . '/generated.csv');
            } finally {
                $filesystem->remove(files: $directory);
            }
        }
    }
}
