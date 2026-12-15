<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\CeseImportSqlGenerator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'capco:cese:generate-import-sql',
    description: 'Generate a MariaDB import script from the CESE petition and signature CSV files.'
)]
final class GenerateCeseImportSqlCommand extends Command
{
    public function __construct(private readonly CeseImportSqlGenerator $generator)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(name: 'petitions-csv', mode: InputArgument::REQUIRED, description: 'Path to the CESE petition CSV')
            ->addArgument(name: 'signatures-csv', mode: InputArgument::REQUIRED, description: 'Path to the CESE signature CSV')
            ->addArgument(name: 'admin-id', mode: InputArgument::REQUIRED, description: 'Database ID of the administrator for official responses')
            ->addArgument(name: 'collect-step-id', mode: InputArgument::REQUIRED, description: 'Database ID of the destination collect step')
            ->addOption(name: 'anonymize', shortcut: null, mode: InputOption::VALUE_NONE, description: 'Replace structured personal data with fictitious values')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $sql = $this->generator->generate(
                petitionsCsv: $input->getArgument(name: 'petitions-csv'),
                signaturesCsv: $input->getArgument(name: 'signatures-csv'),
                adminId: $input->getArgument(name: 'admin-id'),
                stepId: $input->getArgument(name: 'collect-step-id'),
                anonymize: $input->getOption(name: 'anonymize')
            );
        } catch (\RuntimeException $error) {
            $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
            $errorOutput->writeln(messages: $error->getMessage(), options: OutputInterface::OUTPUT_RAW);

            return Command::FAILURE;
        }

        $output->write(messages: $sql, newline: false, options: OutputInterface::OUTPUT_RAW);

        return Command::SUCCESS;
    }
}
