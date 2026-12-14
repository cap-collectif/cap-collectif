<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\GraphQL\Mutation\AddProposalsFromCsvMutation;
use Capco\AppBundle\Import\ImportProposalsFromCsv;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\UserBundle\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Command to execute specifically for IDF import of proposals.
 * First, users shall be imported by capco:import:idf-users
 * Second, images shall be copied on public repository and their url added as "media_url" in the import file.
 * Third, run the import with the csv import file and the proposal form to link the proposals.
 */
class ImportIDFProposalsFromCsvCommand extends Command
{
    protected static $defaultName = 'capco:import:idf-proposals-from-csv';
    protected ?ProposalForm $proposalForm = null;

    protected array $headers;

    public function __construct(
        protected ProposalFormRepository $proposalFormRepository,
        protected ImportProposalsFromCsv $importProposalsFromCsv,
        protected UserRepository $userRepository,
        protected LoggerInterface $logger,
        ?string $name = null
    ) {
        parent::__construct(name: $name);
    }

    protected function configure(): void
    {
        $this->setDescription(description: 'Import idf proposals from CSV file with specified proposal form id')
            ->addArgument(
                name: 'filePath',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the path of the file you want to use.'
            )
            ->addArgument(
                name: 'proposal-form',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the proposal form id where you want to import proposals.'
            )
            ->addOption(name: 'delimiter', shortcut: 'd', mode: InputOption::VALUE_OPTIONAL, description: 'Delimiter used in csv', default: ';')
            ->addOption(name: 'dryRun', shortcut: 'dr', mode: InputOption::VALUE_OPTIONAL, description: '', default: false)
            ->addOption(name: 'skipDuplicateLines', shortcut: 'idl', mode: InputOption::VALUE_OPTIONAL, description: '', default: false)
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): ?int
    {
        $this->importProposalsFromCsv->setFilePath(filePath: $input->getArgument(name: 'filePath'));
        $this->importProposalsFromCsv->setDelimiter(delimiter: $input->getOption(name: 'delimiter'));
        $dryRun = filter_var(value: $input->getOption(name: 'dryRun'), filter: \FILTER_VALIDATE_BOOLEAN);
        $skipDuplicateLines = filter_var(
            value: $input->getOption(name: 'skipDuplicateLines'),
            filter: \FILTER_VALIDATE_BOOLEAN
        );
        $proposalFormId = $input->getArgument(name: 'proposal-form');
        $proposalForm = $this->proposalFormRepository->find(id: $proposalFormId);
        if (!$proposalForm) {
            $output->writeln(messages: '<error>This proposal form doesnt exist</error>');

            return 1;
        }
        $this->importProposalsFromCsv->setProposalForm(proposalForm: $proposalForm);

        try {
            $this->importProposalsFromCsv->permissiveSocialNetworksUrl = true;
            $result = $this->importProposalsFromCsv->import(
                dryRun: $dryRun,
                skipDuplicateLines: $skipDuplicateLines,
                isCli: true,
                output: $output
            );

            $output->writeln(
                messages: '<info>' . $result['importableProposals'] . ' proposals are importable.</info>'
            );
            $output->writeln(
                messages: '<info>'
                    . \count(value: $result['importedProposals'])
                    . ' proposals successfully created.</info>'
            );
            $output->writeln(
                messages: '<info>'
                    . array_sum(array: $result['badLines'])
                    . ' bad data. Lines : '
                    . implode(separator: ',', array: array_keys(array: $result['badLines']))
                    . '  are bad and not imported.</info>'
            );
            $output->writeln(
                messages: '<info>Lines : '
                    . implode(separator: ',', array: $result['duplicates'])
                    . ' already existent and not imported.</info>'
            );
            $output->writeln(
                messages: '<info>'
                    . array_sum(array: $result['mandatoryMissing'])
                    . ' mandatory fields missing. Lines : '
                    . implode(separator: ',', array: array_keys(array: $result['mandatoryMissing']))
                    . ' missing somes required data and not imported.</info>'
            );

            return 0;
        } catch (\Exception $exception) {
            switch ($exception->getMessage()) {
                case AddProposalsFromCsvMutation::EMPTY_FILE:
                    $output->writeln(
                        messages: '<error>Your file with path '
                            . $input->getArgument(name: 'filePath')
                            . ' was not found or no proposal was found in your file. Please verify your path and file\'s content.</error>'
                    );
                    $output->writeln(messages: '<error>Import cancelled. No proposal was created.</error>');

                    return 1;

                case AddProposalsFromCsvMutation::BAD_DATA_MODEL:
                    $output->writeln(messages: '<error>CSV header is not valid</error>');
                    $output->writeln(messages: '<error>Import cancelled. No proposal was created.</error>');

                    return 1;
            }
            $this->logger->error(message: $exception->getMessage());
            $output->writeln(messages: '<error>Something is wrong contact an administrator</error>' . $exception->getMessage());

            return 1;
        }
    }
}
