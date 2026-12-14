<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\CollectParticipantExporter;
use Capco\AppBundle\Command\Service\FilePathResolver\ParticipantsFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Stopwatch\Stopwatch;

class ExportCollectParticipantsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    final public const CAPCO_EXPORT_COLLECT_STEP_PARTICIPANTS = 'capco:export:collect:participants';
    private const BATCH_SIZE = 1000;
    protected string $projectRootDir;

    private bool $append = false;

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        string $projectRootDir,
        private readonly CollectStepRepository $stepRepository,
        private readonly CollectParticipantExporter $stepParticipantExporter,
        private readonly ParticipantsFilePathResolver $participantFilePathResolver,
        private readonly UserRepository $userRepository,
        private readonly ParticipantRepository $participantRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Stopwatch $stopwatch,
        private readonly string $exportDirectory,
    ) {
        parent::__construct(exportUtils: $exportUtils);
        $this->projectRootDir = $projectRootDir;
    }

    /**
     * @throws \Exception
     */
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return 1;
        }

        $count = $this->stepRepository->count(criteria: []);

        if (0 === $count) {
            $style->error(message: 'No collect step found');

            return 0;
        }

        $style->writeln(messages: sprintf('Found %d collect steps', $count));

        $style->note(message: 'Starting the export.');

        $this->stopwatch->start(name: 'export_participants', category: 'Memory usage - Execution time');
        $filesystem = $this->cleanTmpExportsFiles();

        if ($input->getOption(name: 'stepId')) {
            $step = $this->stepRepository->find(id: $input->getOption(name: 'stepId'));
            $collectSteps = $step ? [$step] : [];
        } else {
            $collectSteps = $this->stepRepository->getAllStepsByCollectStep();
        }

        $tableSummary = (new Table(output: $output))
            ->setHeaderTitle(title: 'Export Collect Step Participants')
            ->setStyle(name: 'box-double')
            ->setHeaders(headers: ['Step', 'Participant(s) exported'])
        ;

        $totalParticipants = 0;

        /** @var CollectStep $collectStep */
        foreach ($collectSteps as $collectStep) {
            $this->stepParticipantExporter->initializeStyle(style: $style);

            $filePaths = $this->getFilePaths(step: $collectStep);

            $userExported = $this->exportUsersByBatch(input: $input, step: $collectStep, output: $output);
            $participantsExported = $this->exportParticipantsByBatch(input: $input, step: $collectStep, output: $output);

            $totalParticipants += $userExported + $participantsExported;
            $tableSummary->addRows(rows: [[$collectStep->getTitle(), $totalParticipants], new TableSeparator()]);

            $this->finalizeExportFiles(filesystem: $filesystem, step: $collectStep, filePaths: $filePaths, input: $input, output: $output);
        }

        $tableSummary->setFooterTitle(title: 'Total Participants: ' . $totalParticipants);
        $tableSummary->render();

        $eventInfo = $this->stopwatch->stop(name: 'export_participants')->__toString();
        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::CAPCO_EXPORT_COLLECT_STEP_PARTICIPANTS,
            $eventInfo
        ));

        return 0;
    }

    public function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setName(name: self::CAPCO_EXPORT_COLLECT_STEP_PARTICIPANTS)
            ->setDescription(description: 'Export collect step participants')
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only generate this step.');
    }

    /**
     * @return array<string, string>
     */
    private function getFilePaths(CollectStep $step): array
    {
        $filePaths = [
            ExportVariantsEnum::FULL->value => $this->participantFilePathResolver->getFullExportPath(step: $step),
            ExportVariantsEnum::SIMPLIFIED->value => $this->participantFilePathResolver->getSimplifiedExportPath(step: $step),
        ];

        $this->ensureExportDirectories(filePaths: $filePaths);

        return $filePaths;
    }

    private function exportUsersByBatch(InputInterface $input, CollectStep $step, OutputInterface $output): int
    {
        $offset = 0;
        $countParticipants = 0;

        $this->append = false;

        do {
            $participants = $this->userRepository->getCollectParticipants(step: $step, offset: $offset, limit: self::BATCH_SIZE);

            if (empty($participants)) {
                break;
            }

            $countParticipants += \count(value: $participants);

            $this->stepParticipantExporter->exportCollectParticipants(
                collectStep: $step,
                participants: $participants,
                delimiter: $input->getOption(name: 'delimiter'),
                withHeaders: !$this->append,
                append: $this->append,
                output: $output
            );

            $this->append = true;
            $this->entityManager->clear();
            $offset += self::BATCH_SIZE;
        } while (self::BATCH_SIZE === \count(value: $participants));

        return $countParticipants;
    }

    private function exportParticipantsByBatch(InputInterface $input, CollectStep $step, OutputInterface $output): int
    {
        $offset = 0;
        $countParticipants = 0;

        do {
            $participants = $this->participantRepository->findVotersAndProposalForCollect(collectStep: $step, offset: $offset, limit: self::BATCH_SIZE);

            if (empty($participants)) {
                break;
            }

            $countParticipants += \count(value: $participants);

            $this->stepParticipantExporter->exportCollectParticipants(
                collectStep: $step,
                participants: $participants,
                delimiter: $input->getOption(name: 'delimiter'),
                withHeaders: !$this->append,
                append: $this->append,
                output: $output,
            );

            $this->entityManager->clear();
            $offset += self::BATCH_SIZE;
        } while (self::BATCH_SIZE === \count(value: $participants));

        return $countParticipants;
    }

    /**
     * @param array<string, string> $filePaths
     */
    private function finalizeExportFiles(
        Filesystem $filesystem,
        CollectStep $step,
        array $filePaths,
        InputInterface $input,
        OutputInterface $output
    ): void {
        $tmpFullExport = $filePaths[ExportVariantsEnum::FULL->value] . '.tmp';
        $tmpSimplifiedExport = $filePaths[ExportVariantsEnum::SIMPLIFIED->value] . '.tmp';

        if (file_exists(filename: $tmpFullExport)) {
            $filesystem->rename(origin: $tmpFullExport, target: $filePaths[ExportVariantsEnum::FULL->value], overwrite: true);
        }

        if (file_exists(filename: $tmpSimplifiedExport)) {
            $filesystem->rename(origin: $tmpSimplifiedExport, target: $filePaths[ExportVariantsEnum::SIMPLIFIED->value], overwrite: true);
        }

        foreach ($filePaths as $type => $path) {
            $variant = ExportVariantsEnum::from(value: $type);
            if (file_exists(filename: $path)) {
                $this->executeSnapshot(
                    input: $input,
                    output: $output,
                    id: $step->getType() . '/' . $this->participantFilePathResolver->getFileName(step: $step, variant: $variant)
                );
            }
        }
    }

    private function cleanTmpExportsFiles(): Filesystem
    {
        $finder = (new Finder())->files()->in(dirs: $this->exportDirectory)->name(patterns: '*.tmp');
        $filesystem = new Filesystem();

        foreach ($finder as $file) {
            $filesystem->remove(files: $file->getRealPath());
        }

        return $filesystem;
    }
}
