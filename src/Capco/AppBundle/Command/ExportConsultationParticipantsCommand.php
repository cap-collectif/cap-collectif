<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\ConsultationParticipantExporter;
use Capco\AppBundle\Command\Service\FilePathResolver\ParticipantsFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\ConsultationStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ExportConsultationParticipantsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    public const STEP_FOLDER = 'consultation/';
    protected string $projectRootDir;

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        private readonly ConsultationStepRepository $consultationRepository,
        string $projectRootDir,
        private readonly ConsultationParticipantExporter $exporter,
        private readonly ParticipantsFilePathResolver $participantsFilePathResolver,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager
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

        $count = $this->consultationRepository->count(criteria: []);

        if (0 === $count) {
            $style->error(message: 'No consultation step found');

            return 0;
        }

        $consultationSteps = null;
        if ($input->getOption(name: 'stepId')) {
            $step = $this->consultationRepository->find(id: $input->getOption(name: 'stepId'));
            $consultationSteps = $step ? [$step] : [];
        }

        $count = $consultationSteps ? \count(value: $consultationSteps) : $count;

        $style->writeln(messages: sprintf('Found %d consultations steps', $count));

        $style->note(message: 'Starting the export.');
        $style->progressStart(max: $count);
        $batchSize = ConsultationParticipantExporter::BATCH_SIZE;

        if (null !== $consultationSteps) {
            foreach ($consultationSteps as $consultationStep) {
                $this->exporter->initializeStyle(style: $style);
                $participantsIds = $this->userRepository->getParticipantsIdsConfirmedForAConsultation(consultationStep: $consultationStep);
                if ([] === $participantsIds) {
                    $style->progressAdvance();

                    continue;
                }

                $paths[ExportVariantsEnum::SIMPLIFIED->value] = $this->participantsFilePathResolver->getSimplifiedExportPath(step: $consultationStep);
                $paths[ExportVariantsEnum::FULL->value] = $this->participantsFilePathResolver->getFullExportPath(step: $consultationStep);
                $this->ensureExportDirectories(filePaths: $paths);

                $this->exporter->exportConsultationParticipants(
                    participantsIds: $participantsIds,
                    paths: $paths,
                    delimiter: $input->getOption(name: 'delimiter')
                );

                $style->progressAdvance();

                $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->participantsFilePathResolver->getFileName(step: $consultationStep, variant: ExportVariantsEnum::SIMPLIFIED));
                $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->participantsFilePathResolver->getFileName(step: $consultationStep, variant: ExportVariantsEnum::FULL));
            }
        } else {
            $offset = 0;
            do {
                $consultationSteps = $this->consultationRepository
                    ->getPaginator(limit: $batchSize, offset: $offset)
                    ->getQuery()
                    ->getResult()
                ;

                /** @var ConsultationStep $consultationStep */
                foreach ($consultationSteps as $consultationStep) {
                    $this->exporter->initializeStyle(style: $style);
                    $participantsIds = $this->userRepository->getParticipantsIdsConfirmedForAConsultation(consultationStep: $consultationStep);
                    if ([] === $participantsIds) {
                        $style->progressAdvance();

                        continue;
                    }

                    $paths[ExportVariantsEnum::SIMPLIFIED->value] = $this->participantsFilePathResolver->getSimplifiedExportPath(step: $consultationStep);
                    $paths[ExportVariantsEnum::FULL->value] = $this->participantsFilePathResolver->getFullExportPath(step: $consultationStep);
                    $this->ensureExportDirectories(filePaths: $paths);

                    $this->exporter->exportConsultationParticipants(
                        participantsIds: $participantsIds,
                        paths: $paths,
                        delimiter: $input->getOption(name: 'delimiter')
                    );

                    $style->progressAdvance();

                    $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->participantsFilePathResolver->getFileName(step: $consultationStep, variant: ExportVariantsEnum::SIMPLIFIED));
                    $this->executeSnapshot(input: $input, output: $output, id: self::STEP_FOLDER . $this->participantsFilePathResolver->getFileName(step: $consultationStep, variant: ExportVariantsEnum::FULL));
                }
                $this->entityManager->clear();

                $offset += $batchSize;
            } while (\count(value: $consultationSteps) > 0);
        }

        $style->progressFinish();

        return 0;
    }

    public function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this
            ->setName(name: 'capco:export:consultation:participants')
            ->setDescription(description: 'Export consultation participants')
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only generate this step.');
    }
}
