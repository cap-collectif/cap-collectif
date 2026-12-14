<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\FilePathResolver\ParticipantsFilePathResolver;
use Capco\AppBundle\Command\Service\QuestionnaireParticipantExporter;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ExportQuestionnaireParticipantsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;

    private const STEP_FOLDER = 'questionnaire/';

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        private readonly QuestionnaireRepository $questionnaireRepository,
        private readonly QuestionnaireParticipantExporter $exporter,
        private readonly ParticipantsFilePathResolver $participantsFilePathResolver,
        private readonly string $projectRootDir
    ) {
        parent::__construct(exportUtils: $exportUtils);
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

        $count = $this->questionnaireRepository->count(criteria: []);

        if (0 === $count) {
            $style->error(message: 'No questionnaires found');

            return 0;
        }

        $style->writeln(messages: sprintf('Found %d questionnaires', $count));

        $style->note(message: 'Starting the export.');

        if ($input->getOption(name: 'stepId')) {
            $questionnaire = $this->questionnaireRepository->findOneBy(criteria: ['step' => $input->getOption(name: 'stepId')]);
            $questionnaires = $questionnaire ? [$questionnaire] : [];
        } else {
            $questionnaires = $this->questionnaireRepository->findAll();
        }
        $style->progressStart(max: $count);

        /** @var Questionnaire $questionnaire */
        foreach ($questionnaires as $questionnaire) {
            $questionnaireStep = $questionnaire->getStep();

            if (null === $questionnaireStep) {
                continue;
            }

            $this->ensureExportDirectories(filePaths: [
                ExportVariantsEnum::FULL->value => $this->participantsFilePathResolver->getFullExportPath(step: $questionnaireStep),
                ExportVariantsEnum::SIMPLIFIED->value => $this->participantsFilePathResolver->getSimplifiedExportPath(step: $questionnaireStep),
            ]);

            $this->exporter->initializeStyle(style: $style);
            $this->exporter->exportQuestionnaireParticipants(questionnaire: $questionnaire, delimiter: $input->getOption(name: 'delimiter'));
            $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->participantsFilePathResolver->getFileName(step: $questionnaireStep, variant: ExportVariantsEnum::FULL));
            $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->participantsFilePathResolver->getFileName(step: $questionnaireStep, variant: ExportVariantsEnum::SIMPLIFIED));
            $style->progressAdvance();
        }

        $style->progressFinish();

        return 0;
    }

    public function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this
            ->setName(name: 'capco:export:questionnaire:participants')
            ->setDescription(description: 'Export questionnaire participants')
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only generate this step.');
    }
}
