<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Command\Service\QuestionnaireContributionExporter;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\QuestionnaireStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;
use Symfony\Contracts\Translation\TranslatorInterface;

class ExportQuestionnaireContributionsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    public const CAPCO_EXPORT_QUESTIONNAIRE_CONTRIBUTIONS = 'capco:export:questionnaire:contributions';
    public const STOP_WATCH_MARKER = 'export_questionnaire_contributions';
    private const STEP_FOLDER = 'questionnaire/';
    protected string $projectRootDir;

    public function __construct(
        ExportUtils $exportUtils,
        private readonly QuestionnaireStepRepository $questionnaireStepRepository,
        private readonly ContributionsFilePathResolver $contributionsFilePathResolver,
        private readonly QuestionnaireContributionExporter $questionnaireContributionExporter,
        private readonly Stopwatch $stopwatch,
        private readonly Manager $toggleManager,
        protected TranslatorInterface $translator,
        string $projectRootDir,
    ) {
        $this->projectRootDir = $projectRootDir;

        parent::__construct(exportUtils: $exportUtils);
    }

    /** TODO Remove this method after all export questionnaire has been merged */
    public static function getFileName(
        Questionnaire $questionnaire,
        bool $projectAdmin,
        ?ExportVariantsEnum $variant = ExportVariantsEnum::FULL
    ): string {
        $extension = '.csv';
        $step = $questionnaire->getStep();
        $fileName = '';

        if ($step) {
            $fileName .= ($project = $step->getProject()) ? $project->getSlug() . '_' : '';
            $fileName .= $step->getSlug();
        } else {
            $fileName = $questionnaire->getSlug();
        }

        return self::getShortenedFilename(filename: $fileName, extension: $extension, projectAdmin: $projectAdmin, variant: $variant);
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setName(name: self::CAPCO_EXPORT_QUESTIONNAIRE_CONTRIBUTIONS)
            ->setDescription(
                description: 'Export Contributions from Questionnaire. Exports contain only contributions from users with validated accounts and published responses.'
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

        $this->stopwatch->start(name: self::STOP_WATCH_MARKER, category: 'Memory usage - Execution time');

        $questionnaireStepCount = $this->questionnaireStepRepository->count(criteria: []);

        $style->writeln(messages: sprintf('Found %d questionnaire steps', $questionnaireStepCount));

        if (0 === $questionnaireStepCount) {
            $style->error(message: 'No questionnaire steps to export found');

            return 0;
        }

        if ($input->getOption(name: 'stepId')) {
            $questionnaireStep = $this->questionnaireStepRepository->find(id: $input->getOption(name: 'stepId'));
            $questionnaireSteps = $questionnaireStep ? [$questionnaireStep] : [];
        } else {
            $questionnaireSteps = $this->questionnaireStepRepository->findAllNotEmpty();
        }

        $style->note(message: 'Starting the export.');

        foreach ($questionnaireSteps as $questionnaireStep) {
            $questionnaire = $questionnaireStep->getQuestionnaire();
            if (null === $questionnaire) {
                continue;
            }

            $this->questionnaireContributionExporter->initializeStyle(style: $style);

            $paths[ExportVariantsEnum::SIMPLIFIED->value] = $this->contributionsFilePathResolver->getSimplifiedExportPath(step: $questionnaireStep);
            $paths[ExportVariantsEnum::FULL->value] = $this->contributionsFilePathResolver->getFullExportPath(step: $questionnaireStep);
            $paths[ExportVariantsEnum::GROUPED->value] = $this->contributionsFilePathResolver->getGroupedExportPath(step: $questionnaireStep);
            $this->ensureExportDirectories(filePaths: $paths);

            $this->questionnaireContributionExporter->exportQuestionnaireContributions(
                questionnaireStep: $questionnaireStep,
                delimiter: $input->getOption(name: 'delimiter'),
                paths: $paths
            );

            $style->writeln(messages: "\n<info>Exported the CSV files full : {$paths[ExportVariantsEnum::FULL->value]}</info>");
            $style->writeln(messages: "\n<info>Exported the CSV files simplified : {$paths[ExportVariantsEnum::SIMPLIFIED->value]}</info>\n");
            $style->writeln(messages: "\n<info>Exported the CSV files grouped : {$paths[ExportVariantsEnum::GROUPED->value]}</info>\n");

            $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->contributionsFilePathResolver->getFileName(step: $questionnaireStep, variant: ExportVariantsEnum::FULL));
            $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->contributionsFilePathResolver->getFileName(step: $questionnaireStep, variant: ExportVariantsEnum::SIMPLIFIED));
            $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->contributionsFilePathResolver->getFileName(step: $questionnaireStep, variant: ExportVariantsEnum::GROUPED));
        }

        $this->stopwatch->stop(name: self::STOP_WATCH_MARKER);
        $monitorMemoryAndTime = $this->stopwatch
            ->getEvent(name: self::STOP_WATCH_MARKER)
            ->__toString()
        ;

        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::CAPCO_EXPORT_QUESTIONNAIRE_CONTRIBUTIONS,
            $monitorMemoryAndTime
        ));

        return 0;
    }
}
