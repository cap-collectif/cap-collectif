<?php

namespace Capco\AppBundle\Traits;

trait ExportDirectoryGuardTrait
{
    protected function ensureExportDirectory(string $filePath): void
    {
        $directory = \dirname(path: $filePath);

        if (!is_dir(filename: $directory) && !@mkdir(directory: $directory, permissions: 0755, recursive: true) && !is_dir(filename: $directory)) {
            throw new \RuntimeException(message: sprintf('Cannot create export directory: %s', $directory));
        }
    }

    /**
     * @param array<string, string> $filePaths
     */
    protected function ensureExportDirectories(array $filePaths): void
    {
        foreach ($filePaths as $filePath) {
            $this->ensureExportDirectory(filePath: $filePath);
        }
    }
}
