<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Helper\ConvertCsvToArray;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

abstract class AbstractImportCsvCommand extends Command
{
    final public const ERROR_NO_FILE = 'ERROR_NO_FILE';
    final public const ERROR_EMPTY_FILE = 'ERROR_EMPTY_FILE';

    final public const INPUT_FILE_PATH = 'filePath';
    final public const INPUT_DELIMITER = 'delimiter';
    final public const INPUT_DRY_RUN = 'dryRun';
    protected string $filePath = '';
    protected string $delimiter = ';';
    protected bool $dryRun = false;

    public function __construct(
        string $name,
        protected ConvertCsvToArray $csvReader
    ) {
        parent::__construct(name: $name);
    }

    abstract protected function getRowErrors(array &$row): array;

    abstract protected function importRow(array $row): void;

    abstract protected function handleRuntimeException(
        \RuntimeException $exception,
        OutputInterface $output
    ): int;

    abstract protected function successMessage(int $successCount, OutputInterface $output): int;

    protected function configure()
    {
        $this->setDescription(description: 'Import from a CSV file')
            ->addArgument(
                name: self::INPUT_FILE_PATH,
                mode: InputArgument::REQUIRED,
                description: 'Please provide the path of the file you want to use.'
            )
            ->addOption(
                name: self::INPUT_DELIMITER,
                shortcut: 'd',
                mode: InputOption::VALUE_OPTIONAL,
                description: 'Delimiter used in csv',
                default: ';'
            )
            ->addOption(
                name: self::INPUT_DRY_RUN,
                shortcut: 'dr',
                mode: InputOption::VALUE_OPTIONAL,
                description: 'True to test the file with no real import',
                default: false
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        try {
            $this->setInputs(input: $input);
            $rows = $this->getRows();
            $count = \count(value: $rows);
            $progress = new ProgressBar(output: $output, max: $count - 1);
            $progress->start();
            $errors = $this->loopRows(rows: $rows, progressBar: $progress);
            $progress->finish();
            $this->displayErrors(errors: $errors, output: $output);

            return $this->successMessage(successCount: $count - \count(value: $errors), output: $output);
        } catch (\RuntimeException $exception) {
            return $this->handleRuntimeException(exception: $exception, output: $output);
        }
    }

    protected function getRows(): array
    {
        $rows = $this->csvReader->convert(filename: $this->filePath, delimiter: $this->delimiter);
        if (0 === \count(value: $rows)) {
            throw new \RuntimeException(message: self::ERROR_EMPTY_FILE);
        }

        return $rows;
    }

    protected function loopRows(array $rows, ?ProgressBar $progressBar = null): array
    {
        $loop = 1;
        $errors = [];

        foreach ($rows as $row) {
            $rowErrors = $this->getRowErrors(row: $row);
            if (empty($rowErrors)) {
                $this->importRow(row: $row);
            } else {
                $errors[$loop] = $rowErrors;
            }
            if ($progressBar) {
                $progressBar->advance();
            }

            ++$loop;
        }

        return $errors;
    }

    protected function setInputs(InputInterface $input): void
    {
        $this->setFilePath(input: $input);
        $this->delimiter = $input->getOption(name: self::INPUT_DELIMITER);
        $this->dryRun = $input->getOption(name: self::INPUT_DRY_RUN);
    }

    protected function displayErrors(array $errors, OutputInterface $output): void
    {
        if (!empty($errors)) {
            foreach ($errors as $line => $rowErrors) {
                $output->writeln(
                    messages: "<error>On line {$line} : " . implode(separator: ', ', array: $rowErrors) . '</error>'
                );
            }
            $output->writeln(messages: '<error>' . \count(value: $errors) . ' lines with errors</error>');
        }
    }

    private function setFilePath(InputInterface $input): void
    {
        $filePath = $input->getArgument(name: self::INPUT_FILE_PATH);
        if (!file_exists(filename: $filePath)) {
            throw new \RuntimeException(message: self::ERROR_NO_FILE);
        }
        $this->filePath = $filePath;
    }
}
