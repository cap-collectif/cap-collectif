<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\ConsultationContributionExporter;
use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\ConsultationStepRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Request\Executor;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Stopwatch\Stopwatch;

class ExportConsultationContributionsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;

    public const CAPCO_EXPORT_CONSULTATION_CONTRIBUTIONS = 'capco:export:consultation:contributions';
    private const OPINION_BATCH_SIZE = 50;
    private const CONSULTATION_STEP_BATCH_SIZE = 25;
    protected string $projectRootDir;
    protected Executor $executor;

    public function __construct(
        private readonly Manager $toggleManager,
        ExportUtils $exportUtils,
        string $projectRootDir,
        private readonly Stopwatch $stopwatch,
        private readonly ConsultationContributionExporter $consultationContributionsExporter,
        private readonly OpinionRepository $opinionRepository,
        private readonly ConsultationStepRepository $consultationStepRepository,
        private readonly ContributionsFilePathResolver $contributionsFilePathResolver,
        private readonly EntityManagerInterface $entityManager,
        private readonly string $exportDirectory
    ) {
        $this->projectRootDir = $projectRootDir;

        parent::__construct(exportUtils: $exportUtils);
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setName(name: self::CAPCO_EXPORT_CONSULTATION_CONTRIBUTIONS)
            ->setDescription(
                description: 'Create csv file of contributions from consultation step data.'
            )
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only generate this step.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return 1;
        }

        $this->stopwatch->start(name: 'export_consultation_contributions', category: 'Memory usage - Execution time');

        if ($input->getOption(name: 'stepId')) {
            $consultationStep = $this->consultationStepRepository->find(id: $input->getOption(name: 'stepId'));
            $consultationSteps = $consultationStep ? [$consultationStep] : [];
        } else {
            $consultationSteps = null;
        }

        $stepCount = $consultationSteps ? \count(value: $consultationSteps) : $this->consultationStepRepository->count(criteria: []);

        if (0 === $stepCount) {
            $style->error(message: 'No consultation step found');

            return 0;
        }

        $filesystem = $this->cleanTmpExportsFiles();

        $style->writeln(messages: sprintf('Found %d consultation step', $stepCount));
        $style->note(message: 'Starting the export.');
        $totalOpinions = 0;

        $tableSummary = (new Table(output: $output))
            ->setHeaderTitle(title: 'Export Consultation Step Contributions')
            ->setStyle(name: 'box-double')
            ->setHeaders(headers: ['Step', 'Opinion(s) contributions exported'])
        ;

        if (null !== $consultationSteps) {
            foreach ($consultationSteps as $consultationStep) {
                $this->consultationContributionsExporter->initializeStyle(style: $style);
                $filePaths = $this->getFilePaths(consultationStep: $consultationStep);
                $opinionsExported = $this->exportConsultationStepOpinionsByBatch(
                    input: $input,
                    consultationStep: $consultationStep,
                    filePaths: $filePaths
                );

                $totalOpinions += $opinionsExported;
                $tableSummary->addRows(rows: [[$consultationStep->getTitle(), $opinionsExported], new TableSeparator()]);

                $this->finalizeExportFiles(filesystem: $filesystem, consultationStep: $consultationStep, filePaths: $filePaths, style: $style, input: $input, output: $output);
            }
        } else {
            $offset = 0;
            do {
                $consultationSteps = $this->consultationStepRepository->findBy(criteria: [], orderBy: null, limit: self::CONSULTATION_STEP_BATCH_SIZE, offset: $offset);

                if (empty($consultationSteps)) {
                    break;
                }

                foreach ($consultationSteps as $consultationStep) {
                    $this->consultationContributionsExporter->initializeStyle(style: $style);
                    $filePaths = $this->getFilePaths(consultationStep: $consultationStep);
                    $opinionsExported = $this->exportConsultationStepOpinionsByBatch(
                        input: $input,
                        consultationStep: $consultationStep,
                        filePaths: $filePaths
                    );

                    $totalOpinions += $opinionsExported;
                    $tableSummary->addRows(rows: [[$consultationStep->getTitle(), $opinionsExported], new TableSeparator()]);

                    $this->finalizeExportFiles(filesystem: $filesystem, consultationStep: $consultationStep, filePaths: $filePaths, style: $style, input: $input, output: $output);
                }

                $this->entityManager->clear();
                $offset += self::CONSULTATION_STEP_BATCH_SIZE;
            } while (self::CONSULTATION_STEP_BATCH_SIZE === \count(value: $consultationSteps));
        }

        $tableSummary->setFooterTitle(title: 'Total Opinions: ' . $totalOpinions);
        $tableSummary->render();

        $this->stopwatch->stop(name: 'export_consultation_contributions');
        $monitoreMemoryAndTime = $this->stopwatch
            ->getEvent(name: 'export_consultation_contributions')
            ->__toString()
        ;

        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::CAPCO_EXPORT_CONSULTATION_CONTRIBUTIONS,
            $monitoreMemoryAndTime
        ));

        return 0;
    }

    /**
     * @return array<string, string>
     */
    private function getFilePaths(ConsultationStep $consultationStep): array
    {
        $filePaths = [
            ExportVariantsEnum::FULL->value => $this->contributionsFilePathResolver->getFullExportPath(step: $consultationStep),
            ExportVariantsEnum::SIMPLIFIED->value => $this->contributionsFilePathResolver->getSimplifiedExportPath(step: $consultationStep),
        ];

        $this->ensureExportDirectories(filePaths: $filePaths);

        return $filePaths;
    }

    /**
     * @param array<string, string> $filePaths
     */
    private function exportConsultationStepOpinionsByBatch(InputInterface $input, ConsultationStep $consultationStep, array $filePaths): int
    {
        $offset = 0;
        $countOpinions = 0;
        $append = false;

        do {
            $opinions = $this->opinionRepository->getOpinionsByConsultationStepWithUserConfirmed(
                consultationStep: $consultationStep,
                offset: $offset,
                limit: self::OPINION_BATCH_SIZE
            );

            if (empty($opinions)) {
                break;
            }

            $countOpinions += \count(value: $opinions);

            //            if (!file_exists($filePaths[ExportVariantsEnum::FULL->value]) && !file_exists($filePaths[ExportVariantsEnum::SIMPLIFIED->value])) {
            //                $append = false;
            //            }

            $this->consultationContributionsExporter->exportConsultationContributions(
                opinions: $opinions,
                delimiter: $input->getOption(name: 'delimiter'),
                consultationStep: $consultationStep,
                append: $append,
            );

            $append = true;
            $this->entityManager->clear();
            $offset += self::OPINION_BATCH_SIZE;
        } while (self::OPINION_BATCH_SIZE === \count(value: $opinions));

        return $countOpinions;
    }

    /**
     * @param array<string, string> $filePaths
     */
    private function finalizeExportFiles(
        Filesystem $filesystem,
        ConsultationStep $consultationStep,
        array $filePaths,
        SymfonyStyle $style,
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
                $style->writeln(messages: "\n<info>Exported the CSV files {$type}: {$path}</info>\n");
                $this->executeSnapshot(
                    input: $input,
                    output: $output,
                    id: $consultationStep->getType() . '/' . $this->contributionsFilePathResolver->getFileName(step: $consultationStep, variant: $variant)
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
