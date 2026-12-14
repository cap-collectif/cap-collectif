<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\FilePathResolver\VotesFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalUrlResolver;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Repository\SelectionStepRepository;
use Capco\AppBundle\Service\CsvDataFormatter;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;
use Symfony\Contracts\Translation\TranslatorInterface;

class ExportCollectAndSelectionVotesCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;

    private const BATCH_SIZE = 500;

    private const HEADER_KEYS = [
        ExportHeaders::EXPORT_PROPOSAL_ID,
        ExportHeaders::EXPORT_PROPOSAL_REFERENCE,
        ExportHeaders::EXPORT_PROPOSAL_TITLE,
        ExportHeaders::EXPORT_PROPOSAL_LINK,
        ExportHeaders::EXPORT_PROPOSAL_VOTES_ID,
        ExportHeaders::EXPORT_PROPOSAL_VOTES_RANKING,
        ExportHeaders::EXPORT_PROPOSAL_VOTES_PUBLISHED_AT,
        ExportHeaders::EXPORT_PROPOSAL_VOTES_ANONYMOUS,
        ExportHeaders::EXPORT_PROPOSAL_VOTES_AUTHOR_ID,
    ];

    protected static $defaultName = 'capco:export:collect-selection:votes';

    private readonly string $projectRootDir;

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        string $projectRootDir,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly Stopwatch $stopwatch,
        private readonly VotesFilePathResolver $votesFilePathResolver,
        private readonly EntityManagerInterface $em,
        private readonly TranslatorInterface $translator,
        private readonly ProposalUrlResolver $proposalUrlResolver,
        private readonly SelectionStepRepository $selectionStepRepository,
        private readonly CollectStepRepository $collectStepRepository,
        private readonly CsvDataFormatter $csvDataFormatter,
    ) {
        parent::__construct(exportUtils: $exportUtils);
        $this->projectRootDir = $projectRootDir;
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this
            ->setDescription(
                description: 'Export Votes from Collect Step & Selection Step, contains only proposals from users validated accounts and published responses.'
            )
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given collect or selection step.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);
        $this->assertProjectRootDirIsConfigured();

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return 1;
        }

        $this->stopwatch->start(name: 'export_votes', category: 'Memory usage - Execution time');

        $steps = $this->getSteps(input: $input);
        $stepCount = \count(value: $steps);

        $style->writeln(messages: sprintf('Found %d step(s)', $stepCount));
        $style->note(message: 'Starting the export.');

        $tableSummary = (new Table(output: $output))
            ->setHeaderTitle(title: 'Export collect/selection steps votes')
            ->setStyle(name: 'box-double')
            ->setHeaders(headers: ['Step', 'Proposal(s) votes exported'])
        ;

        $translatedHeaderKeys = [];

        foreach (self::HEADER_KEYS as $key => $header) {
            $translatedHeaderKeys[$key] = $this->translator->trans(id: $header);
        }
        $delimiterOption = $input->getOption(name: 'delimiter');
        $delimiter = \is_string(value: $delimiterOption) && '' !== $delimiterOption
            ? $delimiterOption
            : self::DEFAULT_CSV_DELIMITER;

        $totalVotes = 0;

        foreach ($steps as $step) {
            $path = $this->votesFilePathResolver->getSimplifiedExportPath(step: $step);
            $this->ensureExportDirectory(filePath: $path);

            $handle = fopen(filename: $path, mode: 'w');
            if (!$handle) {
                return Command::FAILURE;
            }

            $this->writeUtf8Bom(handle: $handle);
            fputcsv(stream: $handle, fields: $translatedHeaderKeys, separator: $delimiter);

            $votes = $this->getVotes(step: $step);
            $votesTotalCount = $this->getVotesCount(step: $step);

            $votesCount = 0;

            $progressBar = $style->createProgressBar(max: $votesTotalCount);
            $progressBar->setFormat(
                format: "\n%current%/%max% processed votes(s)  [%bar%] %percent%%"
                . "\n\nTotal Votes Processed: %total_processed%"
                . "\nMemory Used: %memory_used%\n"
            );
            $progressBar->setMessage(message: 'processed vote(s) ');
            $progressBar->setOverwrite(overwrite: false);
            $style->newLine(count: 2);

            /** * @var ProposalSelectionVote $vote */
            foreach ($votes as $vote) {
                $proposal = $vote->getProposal();
                fputcsv(stream: $handle, fields: [
                    $proposal->getId(),
                    $this->quoteReferenceValue(value: $proposal->getFullReference()),
                    $proposal->getTitle(),
                    $this->proposalUrlResolver->__invoke(proposal: $proposal),
                    $vote->getId(),
                    $vote->getPosition() + 1,
                    $this->csvDataFormatter->getNullableDatetime(dateTime: $vote->getPublishedAt()),
                    $this->csvDataFormatter->getReadableBoolean(value: $vote->isPrivate()),
                    $vote->getContributor()->getId(),
                ], separator: $delimiter);

                if (($votesCount % self::BATCH_SIZE) === 0) {
                    $this->em->clear();
                }
                ++$votesCount;

                $memUse = round(num: memory_get_usage() / 1000000, precision: 2) . 'MB';
                $style->writeln(messages: sprintf('Total Votes Processed: %d (memory used: %s)', $votesCount, $memUse));

                $progressBar->setMessage(message: $memUse, name: 'memory_used');
                $progressBar->setMessage(message: (string) $votesCount, name: 'total_processed');
                $progressBar->advance();
                $style->newLine(count: 2);
            }

            fclose(stream: $handle);

            $totalVotes += $votesCount;
            $tableSummary->addRows(rows: [[$step->getTitle(), $votesCount], new TableSeparator()]);
            $style->writeln(messages: "\n<info>Exported the CSV files simplified: {$path}</info>\n");

            if (file_exists(filename: $path)) {
                $this->executeSnapshot(
                    input: $input,
                    output: $output,
                    id: $step->getType() . '/' . $this->votesFilePathResolver->getFileName(step: $step, variant: ExportVariantsEnum::SIMPLIFIED)
                );
            }
        }

        $tableSummary->setFooterTitle(title: 'Total Proposals: ' . $totalVotes);
        $tableSummary->render();

        $eventInfo = $this->stopwatch->stop(name: 'export_votes')->__toString();
        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::$defaultName,
            $eventInfo
        ));

        return 0;
    }

    /**
     * Excel auto-detects UTF-8 when BOM is present.
     *
     * @param resource $handle
     */
    private function writeUtf8Bom($handle): void
    {
        fwrite(stream: $handle, data: "\xEF\xBB\xBF");
    }

    private function quoteReferenceValue(mixed $value): mixed
    {
        return null === $value || '' === $value ? $value : '"' . $value . '"';
    }

    /**
     * @return iterable< ProposalCollectVote|ProposalSelectionVote >
     */
    private function getVotes(AbstractStep $step): iterable
    {
        return match (true) {
            $step instanceof CollectStep => $this->proposalCollectVoteRepository->findForVotesExport(step: $step),
            $step instanceof SelectionStep => $this->proposalSelectionVoteRepository->findForVotesExport(step: $step),
            default => throw new \RuntimeException(message: 'Unexpected step type')
        };
    }

    private function getVotesCount(AbstractStep $step): int
    {
        return match (true) {
            $step instanceof CollectStep => $this->proposalCollectVoteRepository->countForVotesExport(step: $step),
            $step instanceof SelectionStep => $this->proposalSelectionVoteRepository->countForVotesExport(step: $step),
            default => throw new \RuntimeException(message: 'Unexpected step type')
        };
    }

    /**
     * @return array< CollectStep|SelectionStep >
     */
    private function getSteps(InputInterface $input): array
    {
        if ($input->getOption(name: 'stepId')) {
            $stepId = (string) $input->getOption(name: 'stepId');
            $selectionStep = $this->selectionStepRepository->find(id: $stepId);
            $collectStep = $this->collectStepRepository->find(id: $stepId);
            $step = $selectionStep ?? $collectStep;

            if (!$step instanceof CollectStep && !$step instanceof SelectionStep) {
                throw new \InvalidArgumentException(message: sprintf('Step "%s" should be a collect or selection step.', $stepId));
            }

            return [$step];
        }

        $selectionSteps = $this->selectionStepRepository->findWithVotes();
        $collectSteps = $this->collectStepRepository->findWithVotes();

        return array_merge($selectionSteps, $collectSteps);
    }

    private function assertProjectRootDirIsConfigured(): void
    {
        if ('' === $this->projectRootDir) {
            throw new \RuntimeException(message: 'Project root dir should not be empty.');
        }
    }
}
