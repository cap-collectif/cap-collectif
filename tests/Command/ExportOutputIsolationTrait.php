<?php

namespace Capco\Tests\Command;

use Symfony\Component\Filesystem\Filesystem;

/** Restores export files without replacing an output directory that may be a Docker mount. */
trait ExportOutputIsolationTrait
{
    private ?string $isolatedExportDirectory = null;
    private ?string $exportBackupDirectory = null;

    private function isolateExportDirectory(string $directory): void
    {
        $filesystem = new Filesystem();
        $filesystem->mkdir(dirs: $directory);
        $backup = sys_get_temp_dir() . '/capco-export-backup-' . bin2hex(string: random_bytes(length: 8));

        try {
            $filesystem->mirror(originDir: $directory, targetDir: $backup);
        } catch (\Throwable $exception) {
            $filesystem->remove(files: $backup);

            throw $exception;
        }

        // Mark the backup as ready before clearing files, so teardown can recover from a partial cleanup.
        $this->isolatedExportDirectory = $directory;
        $this->exportBackupDirectory = $backup;
        $this->clearExportDirectory(directory: $directory);
    }

    private function restoreExportDirectory(): void
    {
        if (null === $this->isolatedExportDirectory || null === $this->exportBackupDirectory) {
            return;
        }

        $filesystem = new Filesystem();
        $filesystem->mkdir(dirs: $this->isolatedExportDirectory);
        $this->clearExportDirectory(directory: $this->isolatedExportDirectory);
        $filesystem->mirror(originDir: $this->exportBackupDirectory, targetDir: $this->isolatedExportDirectory);
        $filesystem->remove(files: $this->exportBackupDirectory);
        $this->isolatedExportDirectory = null;
        $this->exportBackupDirectory = null;
    }

    private function clearExportDirectory(string $directory): void
    {
        $filesystem = new Filesystem();
        foreach (new \FilesystemIterator(directory: $directory, flags: \FilesystemIterator::SKIP_DOTS) as $entry) {
            $filesystem->remove(files: $entry->getPathname());
        }
    }
}
