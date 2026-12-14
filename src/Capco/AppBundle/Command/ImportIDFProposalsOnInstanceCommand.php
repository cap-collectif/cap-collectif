<?php

namespace Capco\AppBundle\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

#[AsCommand(
    name: 'capco:import:idf-proposals-on-instance',
    description: 'Copy IDF proposal import files to an instance and launch the remote import.'
)]
class ImportIDFProposalsOnInstanceCommand extends Command
{
    private const DEFAULT_REMOTE_APP_DIR = '/var/www';
    private const DEFAULT_REMOTE_MEDIA_ROOT = 'public/media';
    private const DEFAULT_IMPORT_COMMAND = 'capco:import:idf-proposals-from-csv';
    private const REFERENCE_COLUMN = 'Référence administrative - Demande';
    private const MEDIA_URL_COLUMN = 'media_url';
    private const MEDIA_EXTENSION = 'png';

    public function __construct(
        private readonly Filesystem $filesystem,
        ?string $name = null
    ) {
        parent::__construct(name: $name);
    }

    protected function configure(): void
    {
        $this
            ->addArgument(name: 'instanceName', mode: InputArgument::REQUIRED, description: 'Instance name used by capcocli.')
            ->addArgument(name: 'instance-url', mode: InputArgument::REQUIRED, description: 'Instance public host used to generate media URLs.')
            ->addArgument(name: 'mediaDirectory', mode: InputArgument::REQUIRED, description: 'Local media directory to copy.')
            ->addArgument(name: 'importFile', mode: InputArgument::REQUIRED, description: 'Local CSV import file to copy.')
            ->addArgument(name: 'proposalFormId', mode: InputArgument::REQUIRED, description: 'Remote proposal form id.')
            ->addOption(name: 'delimiter', shortcut: 'd', mode: InputOption::VALUE_REQUIRED, description: 'Delimiter used by the CSV import.', default: ';')
            ->addOption(name: 'remote-app-dir', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'Remote application directory.', default: self::DEFAULT_REMOTE_APP_DIR)
            ->addOption(name: 'remote-media-root', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'Remote media root directory.', default: self::DEFAULT_REMOTE_MEDIA_ROOT)
            ->addOption(name: 'import-command', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'Remote Symfony import command.', default: self::DEFAULT_IMPORT_COMMAND)
            ->addOption(name: 'dry-run', shortcut: null, mode: InputOption::VALUE_NONE, description: 'Print capcocli commands without executing them.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);

        $instanceName = (string) $input->getArgument(name: 'instanceName');
        $mediaDirectory = rtrim(string: (string) $input->getArgument(name: 'mediaDirectory'), characters: '/');
        $importFile = (string) $input->getArgument(name: 'importFile');
        $proposalFormId = (string) $input->getArgument(name: 'proposalFormId');
        $instanceUrl = $this->normalizeInstanceUrl(instanceUrl: (string) $input->getArgument(name: 'instance-url'));
        $delimiter = (string) $input->getOption(name: 'delimiter');
        $remoteAppDir = rtrim(string: (string) $input->getOption(name: 'remote-app-dir'), characters: '/');
        $remoteMediaRoot = trim(string: (string) $input->getOption(name: 'remote-media-root'), characters: '/');
        $importCommand = (string) $input->getOption(name: 'import-command');
        $dryRun = (bool) $input->getOption(name: 'dry-run');

        if (1 !== \strlen(string: $delimiter)) {
            $io->error(message: 'The delimiter must be exactly one character.');

            return Command::FAILURE;
        }

        if ('' === $instanceUrl) {
            $io->error(message: 'The instance-url argument is required.');

            return Command::FAILURE;
        }

        if (!$this->filesystem->exists(files: $mediaDirectory) || !is_dir(filename: $mediaDirectory)) {
            $io->error(message: "Media directory not found: {$mediaDirectory}");

            return Command::FAILURE;
        }

        if (!$this->filesystem->exists(files: $importFile) || !is_file(filename: $importFile)) {
            $io->error(message: "Import file not found: {$importFile}");

            return Command::FAILURE;
        }

        $remoteMediaDirectory = basename(path: $mediaDirectory);
        $remoteImportFile = basename(path: $importFile);
        if ('' === $remoteMediaDirectory || '' === $remoteImportFile) {
            $io->error(message: 'Unable to determine remote file or directory names.');

            return Command::FAILURE;
        }

        try {
            $csvUpdateSummary = $this->addMediaUrlsToImportCsv(
                importFile: $importFile,
                mediaDirectory: $mediaDirectory,
                remoteMediaDirectory: $remoteMediaDirectory,
                instanceUrl: $instanceUrl,
                remoteMediaRoot: $remoteMediaRoot,
                delimiter: $delimiter,
                dryRun: $dryRun
            );
        } catch (\RuntimeException $exception) {
            $io->error(message: $exception->getMessage());

            return Command::FAILURE;
        }

        $io->info(message: sprintf(
            '%s: %d rows read, %d rows updated, %d missing media files.',
            $dryRun ? 'CSV update preview' : 'CSV updated',
            $csvUpdateSummary['rowsRead'],
            $csvUpdateSummary['updatedRows'],
            $csvUpdateSummary['missingMedias']
        ));
        if (!$dryRun) {
            $io->info(message: "Backup created: {$importFile}.bak");
        }

        $commands = [
            ['capcocli', 'copy', $instanceName, $mediaDirectory],
            ['capcocli', 'copy', $instanceName, $importFile],
            ['capcocli', 'exec', $instanceName, $this->buildRemoteCommand(remoteAppDir: $remoteAppDir, remoteMediaDirectory: $remoteMediaDirectory, remoteImportFile: $remoteImportFile, proposalFormId: $proposalFormId, delimiter: $delimiter, remoteMediaRoot: $remoteMediaRoot, importCommand: $importCommand)],
        ];

        foreach ($commands as $command) {
            $io->comment(message: $this->formatCommand(command: $command));

            if ($dryRun) {
                continue;
            }

            $exitCode = $this->runProcess(command: $command, output: $output);
            if (Command::SUCCESS !== $exitCode) {
                $io->error(message: sprintf('Command failed with exit code %d.', $exitCode));

                return $exitCode;
            }
        }

        $io->success(message: $dryRun ? 'Dry run completed.' : 'IDF proposals import launched successfully.');

        return Command::SUCCESS;
    }

    /**
     * @param list<string> $command
     */
    protected function runProcess(array $command, OutputInterface $output): int
    {
        $process = new Process(command: $command);
        $process->setTimeout(timeout: null);
        $process->run(callback: static function (string $type, string $buffer) use ($output): void {
            $output->write(messages: $buffer);
        });

        return $process->getExitCode() ?? Command::FAILURE;
    }

    private function buildRemoteCommand(
        string $remoteAppDir,
        string $remoteMediaDirectory,
        string $remoteImportFile,
        string $proposalFormId,
        string $delimiter,
        string $remoteMediaRoot,
        string $importCommand
    ): string {
        $remoteMediaTargetDirectory = $remoteMediaRoot . '/' . $remoteMediaDirectory;
        $shellCommand = implode(separator: ' && ', array: [
            'cd ' . escapeshellarg(arg: $remoteAppDir),
            'mkdir -p ' . escapeshellarg(arg: $remoteMediaTargetDirectory),
            'cp -R ' . escapeshellarg(arg: $remoteMediaDirectory) . '/. ' . escapeshellarg(arg: $remoteMediaTargetDirectory),
            'rm -rf ' . escapeshellarg(arg: $remoteMediaDirectory),
            sprintf(
                'php -d memory_limit=-1 bin/console %s %s %s -d %s',
                escapeshellarg(arg: $importCommand),
                escapeshellarg(arg: '/' . $remoteImportFile),
                escapeshellarg(arg: $proposalFormId),
                escapeshellarg(arg: $delimiter)
            ),
        ]);

        $diagnosticCommand = implode(separator: '; ', array: [
            $shellCommand,
            'status=$?',
            'if [ "$status" -ne 0 ]; then echo "[ERROR] Remote IDF proposal import failed with exit code $status"; pwd; ls -lah ' . escapeshellarg(arg: $remoteImportFile) . ' ' . escapeshellarg(arg: $remoteMediaTargetDirectory) . ' 2>&1 || true; exit "$status"; fi',
        ]);

        return 'sh -lc ' . escapeshellarg(arg: $diagnosticCommand);
    }

    /**
     * @param list<string> $command
     */
    private function formatCommand(array $command): string
    {
        $mappedCommand = [];

        foreach ($command as $key => $value) {
            $mappedCommand[$key] = \escapeshellarg(arg: $value);
        }

        return implode(separator: ' ', array: $mappedCommand);
    }

    /**
     * @return array{rowsRead: int, updatedRows: int, missingMedias: int}
     */
    private function addMediaUrlsToImportCsv(
        string $importFile,
        string $mediaDirectory,
        string $remoteMediaDirectory,
        string $instanceUrl,
        string $remoteMediaRoot,
        string $delimiter,
        bool $dryRun
    ): array {
        [$headers, $rows] = $this->readCsv(importFile: $importFile, delimiter: $delimiter);

        if (!\in_array(needle: self::REFERENCE_COLUMN, haystack: $headers, strict: true)) {
            throw new \RuntimeException(message: 'Column not found: ' . self::REFERENCE_COLUMN);
        }

        if (!\in_array(needle: self::MEDIA_URL_COLUMN, haystack: $headers, strict: true)) {
            $headers[] = self::MEDIA_URL_COLUMN;
        }

        $updatedRows = 0;
        $missingMedias = 0;
        foreach ($rows as &$row) {
            $reference = trim(string: $row[self::REFERENCE_COLUMN] ?? '');
            if ('' === $reference) {
                continue;
            }

            $mediaFile = $mediaDirectory . '/' . $reference . '.' . self::MEDIA_EXTENSION;
            if (!is_file(filename: $mediaFile)) {
                ++$missingMedias;

                continue;
            }

            $row[self::MEDIA_URL_COLUMN] = sprintf(
                'https://%s/%s/%s.%s',
                $instanceUrl,
                $this->buildPublicMediaPath(remoteMediaRoot: $remoteMediaRoot, remoteMediaDirectory: $remoteMediaDirectory),
                $reference,
                self::MEDIA_EXTENSION
            );

            ++$updatedRows;
        }
        unset($row);

        if (!$dryRun) {
            $this->filesystem->copy(originFile: $importFile, targetFile: $importFile . '.bak', overwriteNewerFiles: true);
            $this->writeCsv(importFile: $importFile, headers: $headers, rows: $rows, delimiter: $delimiter);
        }

        return [
            'rowsRead' => \count(value: $rows),
            'updatedRows' => $updatedRows,
            'missingMedias' => $missingMedias,
        ];
    }

    private function normalizeInstanceUrl(string $instanceUrl): string
    {
        return preg_replace(pattern: '#^https?://#', replacement: '', subject: rtrim(string: trim(string: $instanceUrl), characters: '/')) ?? trim(string: $instanceUrl);
    }

    private function buildPublicMediaPath(string $remoteMediaRoot, string $remoteMediaDirectory): string
    {
        $publicMediaRoot = preg_replace(pattern: '#^public/?#', replacement: '', subject: trim(string: $remoteMediaRoot, characters: '/')) ?? '';

        return trim(string: $publicMediaRoot . '/' . $remoteMediaDirectory, characters: '/');
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<string, string>>}
     */
    private function readCsv(string $importFile, string $delimiter): array
    {
        $handle = fopen(filename: $importFile, mode: 'r');
        if (false === $handle) {
            throw new \RuntimeException(message: "Unable to open import file: {$importFile}");
        }

        $headers = fgetcsv(stream: $handle, length: 0, separator: $delimiter);
        if (false === $headers) {
            fclose(stream: $handle);

            throw new \RuntimeException(message: 'Import file is empty.');
        }

        $transform = static fn (string $header): string => preg_replace(pattern: '/^\xEF\xBB\xBF/', replacement: '', subject: $header) ?? $header;

        $mappedHeaders = [];

        foreach ($headers as $key => $header2) {
            $mappedHeaders[$key] = $transform(header: $header2);
        }

        $headers = $mappedHeaders;

        $rows = [];
        while (false !== ($values = fgetcsv(stream: $handle, length: 0, separator: $delimiter))) {
            if ([null] === $values || [] === $values) {
                continue;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $values[$index] ?? '';
            }
            $rows[] = $row;
        }

        fclose(stream: $handle);

        return [$headers, $rows];
    }

    /**
     * @param array<int, string>                $headers
     * @param array<int, array<string, string>> $rows
     */
    private function writeCsv(string $importFile, array $headers, array $rows, string $delimiter): void
    {
        $handle = fopen(filename: $importFile, mode: 'w');
        if (false === $handle) {
            throw new \RuntimeException(message: "Unable to write import file: {$importFile}");
        }

        fputcsv(stream: $handle, fields: $headers, separator: $delimiter);
        foreach ($rows as $row) {
            $transform = static fn (string $header): string => $row[$header] ?? '';

            $mappedHeaders = [];

            foreach ($headers as $key => $header) {
                $mappedHeaders[$key] = $transform(header: $header);
            }

            fputcsv(
                stream: $handle,
                fields: $mappedHeaders,
                separator: $delimiter
            );
        }

        fclose(stream: $handle);
    }
}
