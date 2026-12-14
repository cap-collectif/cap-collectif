<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\DebateParticipantExporter;
use Capco\AppBundle\Command\Service\FilePathResolver\ParticipantsFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\DebateRepository;
use Capco\AppBundle\Repository\DebateStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ExportDebateParticipantsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    public const STEP_FOLDER = 'debate/';

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        private readonly DebateRepository $debateRepository,
        private readonly DebateStepRepository $debateStepRepository,
        private readonly DebateParticipantExporter $exporter,
        private readonly ParticipantsFilePathResolver $participantsFilePathResolver,
        private readonly string $projectRootDir
    ) {
        parent::__construct(exportUtils: $exportUtils);
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return 1;
        }

        $debates = null;
        if ($input->getOption(name: 'stepId')) {
            $debateStep = $this->debateStepRepository->find(id: $input->getOption(name: 'stepId'));
            $debate = $debateStep ? $debateStep->getDebate() : null;
            $debates = $debate ? [$debate] : [];
        } elseif ($input->getOption(name: 'debateId')) {
            $debate = $this->debateRepository->find(id: $input->getOption(name: 'debateId'));
            $debates = $debate ? [$debate] : [];
        }

        $count = $debates ? \count(value: $debates) : $this->debateRepository->count(criteria: []);

        if (0 === $count) {
            $style->error(message: 'No debate found');

            return 0;
        }

        $style->writeln(messages: sprintf('Found %d debates', $count));

        $style->note(message: 'Starting the export.');

        $debates ??= $this->debateRepository->findAll();
        $style->progressStart(max: $count);

        foreach ($debates as $debate) {
            /** @var ?DebateStep $debateStep */
            $debateStep = $debate->getStep();
            if (null === $debateStep?->getDebate()) {
                continue;
            }

            $this->ensureExportDirectories(filePaths: [
                ExportVariantsEnum::FULL->value => $this->participantsFilePathResolver->getFullExportPath(step: $debateStep),
                ExportVariantsEnum::SIMPLIFIED->value => $this->participantsFilePathResolver->getSimplifiedExportPath(step: $debateStep),
            ]);
            $this->exporter->initializeStyle(style: $style);
            $this->exporter->exportDebateParticipants(debateStep: $debateStep, delimiter: $input->getOption(name: 'delimiter'));
            $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->participantsFilePathResolver->getFileName(step: $debateStep, variant: ExportVariantsEnum::FULL));
            $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->participantsFilePathResolver->getFileName(step: $debateStep, variant: ExportVariantsEnum::SIMPLIFIED));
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
            ->setName(name: 'capco:export:debate:participants')
            ->setDescription(description: 'Export debate participants')
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given debate step.');
        $this->addOption(name: 'debateId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given debate.');
    }
}
