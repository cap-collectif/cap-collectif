<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\DebateVoteExporter;
use Capco\AppBundle\Command\Service\FilePathResolver\VotesFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\DebateStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ExportDebateVotesCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    private string $projectRootDir;

    public function __construct(
        ExportUtils $exportUtils,
        private Manager $toggleManager,
        private DebateStepRepository $debateStepRepository,
        private DebateVoteExporter $exporter,
        private VotesFilePathResolver $votesFilePathResolver,
        string $projectRootDir
    ) {
        parent::__construct(exportUtils: $exportUtils);
        $this->projectRootDir = $projectRootDir;
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return 1;
        }

        $debateSteps = null;
        $stepId = $input->getOption(name: 'stepId') ?: $input->getOption(name: 'debateStepId');
        if ($stepId) {
            $debateStep = $this->debateStepRepository->find(id: $stepId);
            $debateSteps = $debateStep ? [$debateStep] : [];
        }

        $count = $debateSteps ? \count(value: $debateSteps) : $this->debateStepRepository->count(criteria: []);

        if (0 === $count) {
            $style->error(message: 'No debate found');

            return 0;
        }

        $style->writeln(messages: sprintf('Found %d debates', $count));

        $style->note(message: 'Starting the export.');

        $debateSteps ??= $this->debateStepRepository->findAll();
        $style->progressStart(max: $count);

        foreach ($debateSteps as $debateStep) {
            $debate = $debateStep->getDebate();
            if (null === $debate) {
                continue;
            }

            $this->ensureExportDirectories(filePaths: [
                ExportVariantsEnum::FULL->value => $this->votesFilePathResolver->getFullExportPath(step: $debateStep),
                ExportVariantsEnum::SIMPLIFIED->value => $this->votesFilePathResolver->getSimplifiedExportPath(step: $debateStep),
            ]);
            $this->exporter->initializeStyle(style: $style);
            $this->exporter->exportDebateVotes(debate: $debate, debateStep: $debateStep, delimiter: $input->getOption(name: 'delimiter'));
            $this->executeSnapshot(input: $input, output: $output, id: 'debate/' . $this->votesFilePathResolver->getFileName(step: $debateStep, variant: ExportVariantsEnum::FULL));
            $this->executeSnapshot(input: $input, output: $output, id: 'debate/' . $this->votesFilePathResolver->getFileName(step: $debateStep, variant: ExportVariantsEnum::SIMPLIFIED));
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
            ->setName(name: 'capco:export:debate:votes')
            ->setDescription(description: 'Export debate votes')
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given debate step.');
        $this->addOption(name: 'debateStepId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given debate step.');
    }
}
