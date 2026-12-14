<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\DebateContributionExporter;
use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\DebateRepository;
use Capco\AppBundle\Repository\DebateStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;

class ExportDebateContributionsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    final public const STEP_FOLDER = 'debate/';

    private const CAPCO_EXPORT_DEBATE_CONTRIBUTIONS = 'capco:export:debate:contributions';
    private readonly string $projectRootDir;

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        private readonly DebateRepository $debateRepository,
        private readonly DebateStepRepository $debateStepRepository,
        private readonly DebateContributionExporter $debateContributionExporter,
        private readonly ContributionsFilePathResolver $contributionsFilePathResolver,
        private readonly EntityManagerInterface $entityManager,
        private readonly Stopwatch $stopwatch,
        string $projectRootDir
    ) {
        $this->projectRootDir = $projectRootDir;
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

        $this->stopwatch->start(name: 'export_proposals');
        if (null !== $debates) {
            foreach ($debates as $debate) {
                $this->debateContributionExporter->initializeStyle(style: $style);
                $this->ensureExportDirectories(filePaths: [
                    ExportVariantsEnum::SIMPLIFIED->value => $this->contributionsFilePathResolver->getSimplifiedExportPath(step: $debate->getStep()),
                    ExportVariantsEnum::FULL->value => $this->contributionsFilePathResolver->getFullExportPath(step: $debate->getStep()),
                ]);
                $this->debateContributionExporter->exportDebateContributions(
                    debate: $debate,
                    output: $output,
                    delimiter: $input->getOption(name: 'delimiter')
                );

                $this->executeSnapshot(
                    input: $input,
                    output: $output,
                    id: self::STEP_FOLDER . $this->contributionsFilePathResolver->getFileName(step: $debate->getStep(), variant: ExportVariantsEnum::SIMPLIFIED)
                );
                $this->executeSnapshot(
                    input: $input,
                    output: $output,
                    id: self::STEP_FOLDER . $this->contributionsFilePathResolver->getFileName(step: $debate->getStep(), variant: ExportVariantsEnum::FULL)
                );
            }
        } else {
            $offset = 0;
            $batchSize = DebateContributionExporter::BATCH_SIZE;
            do {
                $debates = $this->debateRepository->findDebateByAllArgumentsWithConfirmedUser(debateOffset: $offset, maxResults: $batchSize);
                foreach ($debates as $debate) {
                    $this->debateContributionExporter->initializeStyle(style: $style);
                    $this->ensureExportDirectories(filePaths: [
                        ExportVariantsEnum::SIMPLIFIED->value => $this->contributionsFilePathResolver->getSimplifiedExportPath(step: $debate->getStep()),
                        ExportVariantsEnum::FULL->value => $this->contributionsFilePathResolver->getFullExportPath(step: $debate->getStep()),
                    ]);
                    $this->debateContributionExporter->exportDebateContributions(
                        debate: $debate,
                        output: $output,
                        delimiter: $input->getOption(name: 'delimiter')
                    );

                    $this->executeSnapshot(
                        input: $input,
                        output: $output,
                        id: self::STEP_FOLDER . $this->contributionsFilePathResolver->getFileName(step: $debate->getStep(), variant: ExportVariantsEnum::SIMPLIFIED)
                    );
                    $this->executeSnapshot(
                        input: $input,
                        output: $output,
                        id: self::STEP_FOLDER . $this->contributionsFilePathResolver->getFileName(step: $debate->getStep(), variant: ExportVariantsEnum::FULL)
                    );
                }
                $this->entityManager->clear();
                $offset += $batchSize;
            } while (\count(value: $debates) > 0);
        }

        $this->stopwatch->stop(name: 'export_proposals');
        $monitoreMemoryAndTime = $this->stopwatch
            ->getEvent(name: 'export_proposals')
            ->__toString()
        ;

        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::CAPCO_EXPORT_DEBATE_CONTRIBUTIONS,
            $monitoreMemoryAndTime
        ));

        return 0;
    }

    public function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this
            ->setName(name: self::CAPCO_EXPORT_DEBATE_CONTRIBUTIONS)
            ->setDescription(description: 'Export debate contributions')
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given debate step.');
        $this->addOption(name: 'debateId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given debate.');
    }
}
