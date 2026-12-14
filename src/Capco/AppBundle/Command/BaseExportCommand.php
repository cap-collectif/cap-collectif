<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Traits\ExportDirectoryGuardTrait;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

abstract class BaseExportCommand extends Command
{
    use ExportDirectoryGuardTrait;

    final public const DEFAULT_CSV_DELIMITER = ';';
    protected bool $snapshot;

    public function __construct(
        protected ExportUtils $exportUtils
    ) {
        parent::__construct();
    }

    public static function getShortenedFilename(
        string $filename,
        string $extension = '.csv',
        bool $projectAdmin = false,
        ExportVariantsEnum $variant = ExportVariantsEnum::FULL
    ): string {
        // If filename is too long (> 255) it will cause an error since it includes path, we check for 230 characters
        if (\strlen(string: $filename) >= 230) {
            $filename = md5(string: $filename);
        }

        if ($projectAdmin) {
            return "{$filename}-project-admin{$extension}";
        }

        if (ExportVariantsEnum::SIMPLIFIED === $variant) {
            return "{$filename}_simplified{$extension}";
        }

        return $filename . $extension;
    }

    protected function configure(): void
    {
        $this->addOption(
            name: 'snapshot',
            shortcut: 's',
            mode: InputOption::VALUE_NONE,
            description: 'Use the export for a snapshot, by replacing dynamic data with placeholders.'
        )->addOption(
            name: 'delimiter',
            shortcut: 'd',
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Define the delimiter used in the CSV file.',
            default: self::DEFAULT_CSV_DELIMITER
        )->addOption(
            name: 'force',
            shortcut: false,
            mode: InputOption::VALUE_NONE,
            description: 'Set this option to force export even if feature toggle "export" is disabled.'
        );
    }

    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        $this->snapshot = $input->getOption(name: 'snapshot') ?: false;
        $this->snapshot
            ? $this->exportUtils->enableSnapshotMode()
            : $this->exportUtils->disableSnapshotMode();
    }
}
