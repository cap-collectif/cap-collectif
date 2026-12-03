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
        $filesystem->mkdir($directory);
        $backup = sys_get_temp_dir() . '/capco-export-backup-' . bin2hex(random_bytes(8));

        try {
            $filesystem->mirror($directory, $backup);
        } catch (\Throwable $exception) {
            $filesystem->remove($backup);

            throw $exception;
        }

        // Mark the backup as ready before clearing files, so teardown can recover from a partial cleanup.
        $this->isolatedExportDirectory = $directory;
        $this->exportBackupDirectory = $backup;
        $this->clearExportDirectory($directory);
    }

    private function restoreExportDirectory(): void
    {
        if (null === $this->isolatedExportDirectory || null === $this->exportBackupDirectory) {
            return;
        }

        $filesystem = new Filesystem();
        $filesystem->mkdir($this->isolatedExportDirectory);
        $this->clearExportDirectory($this->isolatedExportDirectory);
        $filesystem->mirror($this->exportBackupDirectory, $this->isolatedExportDirectory);
        $filesystem->remove($this->exportBackupDirectory);
        $this->isolatedExportDirectory = null;
        $this->exportBackupDirectory = null;
    }

    private function clearExportDirectory(string $directory): void
    {
        $filesystem = new Filesystem();
        foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $entry) {
            $filesystem->remove($entry->getPathname());
        }
    }
}
