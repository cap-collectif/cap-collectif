<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Repository\ConsultationRepository;
use Capco\AppBundle\Repository\ConsultationStepRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionTypeRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ImportConsultationFromCsvCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $userRepository,
        private readonly ConsultationStepRepository $consultationStepRepository,
        private readonly ConsultationRepository $consultationRepository,
        private readonly OpinionRepository $opinionRepository,
        private readonly OpinionTypeRepository $opinionTypeRepository,
        private readonly ProjectRepository $projectRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:import:consultation-from-csv')
            ->setDescription(
                description: 'Import consultation from CSV file with specified author and consultation step'
            )
            ->addArgument(
                name: 'filePath',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the path of the file you want to use.'
            )
            ->addArgument(
                name: 'user',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the email of the author you want to use.'
            )
            ->addArgument(
                name: 'step',
                mode: InputArgument::OPTIONAL,
                description: 'Please provide the slug of the consultation step you want to use (optional - if not provided, consultation will not be tied to any step)'
            )
            ->addOption(
                name: 'force',
                shortcut: 'f',
                mode: InputOption::VALUE_NONE,
                description: 'Set this option to force data import even if opinion with same title are found.'
            )
            ->addOption(
                name: 'delimiter',
                shortcut: 'd',
                mode: InputOption::VALUE_OPTIONAL,
                description: 'Delimiter used in csv',
                default: ';'
            )
            ->addOption(
                name: 'pinned',
                shortcut: 'p',
                mode: InputOption::VALUE_NONE,
                description: 'Set this option to pin all imported opinions.'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->import(input: $input, output: $output);
    }

    protected function import(InputInterface $input, OutputInterface $output): int
    {
        $user = $this->validateAndGetUser(userEmail: $input->getArgument(name: 'user'), output: $output);
        if (!$user) {
            return Command::FAILURE;
        }

        $consultationStep = $this->validateAndGetConsultationStep(stepSlug: $input->getArgument(name: 'step'), output: $output);

        $filePath = $input->getArgument(name: 'filePath');
        $delimiter = $input->getOption(name: 'delimiter') ?? ';';

        if (!file_exists(filename: $filePath)) {
            throw new \RuntimeException(message: "File not found: {$filePath}");
        }

        $rows = $this->getOpinions(filePath: $filePath, delimiter: $delimiter);

        return $this->processOpinions(rows: $rows, consultationStep: $consultationStep, user: $user, input: $input, output: $output);
    }

    /**
     * @return \Generator<int, array<int, string>>
     */
    protected function getOpinions(string $filePath, string $delimiter): \Generator
    {
        $file = new \SplFileObject(filename: $filePath, mode: 'r');
        $file->setFlags(
            flags: \SplFileObject::READ_CSV
            | \SplFileObject::SKIP_EMPTY
            | \SplFileObject::READ_AHEAD
        );
        $file->setCsvControl(separator: $delimiter);

        foreach ($file as $row) {
            if (\is_array(value: $row) && array_is_list(array: $row) && array_reduce(array: $row, callback: fn ($carry, $v) => $carry && \is_string(value: $v), initial: true)) {
                yield $row;
            }
        }
    }

    private function validateAndGetUser(string $userEmail, OutputInterface $output): ?User
    {
        $user = $this->userRepository->findOneByCanonicalEmail(email: $userEmail);

        if (!$user) {
            $this->displayError(output: $output, message: "Unknown user {$userEmail}. Please provide an existing user email.");
        }

        return $user;
    }

    private function validateAndGetConsultationStep(?string $stepSlug, OutputInterface $output): ?ConsultationStep
    {
        if (!$stepSlug) {
            $output->writeln(messages: '<comment>No consultation step provided. Consultations will be created without being tied to a step.</comment>');

            return null;
        }

        $consultationStep = $this->consultationStepRepository->findOneBy(criteria: ['slug' => $stepSlug]);

        if (!$consultationStep) {
            $this->displayError(output: $output, message: "Unknown consultation step {$stepSlug}. Please provide an existing consultation step slug.");
        }

        return $consultationStep;
    }

    /**
     * .@param \Generator<int, array<int, string>> $rows.
     */
    private function processOpinions(
        \Generator $rows,
        ?ConsultationStep $consultationStep,
        User $user,
        InputInterface $input,
        OutputInterface $output
    ): int {
        $rowsArray = iterator_to_array(iterator: $rows);

        if (empty($rowsArray)) {
            return Command::SUCCESS;
        }

        $headers = $rowsArray[0];
        unset($rowsArray[0]);

        // Pre-load all data to avoid N+1 queries
        $caches = $this->preloadData(rows: $rowsArray, consultationStep: $consultationStep, output: $output);

        $defaultConsultation = $consultationStep?->getFirstConsultation();

        $progress = new ProgressBar(output: $output, max: \count(value: $rowsArray));
        $progress->start();

        $position = 1;
        $batchSize = 50;
        $processedCount = 0;

        foreach ($rowsArray as $index => $rowData) {
            if (\count(value: $rowData) !== \count(value: $headers)) {
                throw new \RuntimeException(message: "Row {$index} does not match number of columns.");
            }

            $projectTitle = $this->extractProjectTitle(rowData: $rowData);
            $stepTitle = $this->extractStepTitle(rowData: $rowData);

            $rowConsultationStep = $consultationStep; // Default to command argument
            if ($projectTitle && $stepTitle) {
                $cacheKey = $projectTitle . '|' . $stepTitle;
                if (!isset($caches['steps'][$cacheKey])) {
                    $project = $this->getOrCreateProjectCached(title: $projectTitle, user: $user, projectsCache: $caches['projects'], output: $output);
                    $caches['steps'][$cacheKey] = $this->getOrCreateConsultationStepForProjectCached(title: $stepTitle, project: $project, output: $output);
                }
                $rowConsultationStep = $caches['steps'][$cacheKey];
            }

            $consultation = $this->determineConsultationCached(rowData: $rowData, consultationStep: $rowConsultationStep, defaultConsultation: $defaultConsultation, consultationsCache: $caches['consultations'], output: $output);
            $sectionDescription = $this->extractSectionDescription(rowData: $rowData);
            $opinionType = $this->getOrCreateOpinionTypeCached(path: $rowData[1], consultation: $consultation, sectionDescription: $sectionDescription, opinionTypesCache: $caches['opinionTypes'], output: $output);

            $opinion = $this->createOrUpdateOpinionCached(
                rowData: $rowData,
                consultation: $consultation,
                opinionType: $opinionType,
                user: $user,
                position: $position,
                input: $input,
                existingOpinionsCache: $caches['existingOpinions'],
                output: $output
            );

            if (Command::FAILURE === $opinion) {
                return Command::FAILURE;
            }

            $progress->advance();
            ++$position;
            ++$processedCount;

            if (0 === $processedCount % $batchSize) {
                $this->em->flush();
            }
        }

        $this->em->flush();
        $progress->finish();

        $this->displaySuccess(output: $output, count: \count(value: $rowsArray));

        return Command::SUCCESS;
    }

    /**
     * Pre-load all data from CSV to avoid N+1 queries.
     *
     * @param array<int, array<int, string>> $rows
     *
     * @return array{projects: array<string, Project>, consultations: array<string, Consultation>, opinionTypes: array<string, OpinionType>, existingOpinions: array<string, Opinion>}
     */
    private function preloadData(
        array $rows,
        ?ConsultationStep $consultationStep,
        OutputInterface $output
    ): array {
        $output->writeln(messages: '<info>Pre-loading data to optimize performance...</info>');

        $projectTitles = [];
        $consultationTitles = [];
        $opinionTitles = [];

        foreach ($rows as $rowData) {
            if ($projectTitle = $this->extractProjectTitle(rowData: $rowData)) {
                $projectTitles[$projectTitle] = true;
            }
            if ($consultationTitle = $this->extractConsultationTitle(rowData: $rowData)) {
                $consultationTitles[$consultationTitle] = true;
            }
            if (isset($rowData[0])) {
                $opinionTitles[$rowData[0]] = true;
            }
        }

        $projects = [];
        if (!empty($projectTitles)) {
            $loadedProjects = $this->projectRepository->findBy(criteria: ['title' => array_keys(array: $projectTitles)]);
            foreach ($loadedProjects as $project) {
                \assert(assertion: $project instanceof Project);
                $title = $project->getTitle();
                \assert(assertion: \is_string(value: $title));
                $projects[$title] = $project;
            }
        }

        /** @var array<string, Consultation> $consultations */
        $consultations = [];
        if (!empty($consultationTitles)) {
            $criteria = ['title' => array_keys(array: $consultationTitles)];
            if ($consultationStep) {
                $criteria['step'] = $consultationStep;
            }
            $loadedConsultations = $this->consultationRepository->findBy(criteria: $criteria);
            foreach ($loadedConsultations as $consultation) {
                \assert(assertion: $consultation instanceof Consultation);
                $key = $consultation->getTitle() . '|' . ($consultation->getStep()?->getId() ?? 'null');
                $consultations[$key] = $consultation;
            }
        }

        /** @var array<string, OpinionType> $opinionTypes */
        $opinionTypes = [];
        if ($consultationStep) {
            $allConsultations = $consultationStep->getConsultations();
            foreach ($allConsultations as $consultation) {
                $types = $this->opinionTypeRepository->findBy(criteria: ['consultation' => $consultation]);
                foreach ($types as $type) {
                    \assert(assertion: $type instanceof OpinionType);
                    $key = $this->getOpinionTypeCacheKey(title: $type->getTitle(), consultation: $consultation, parent: $type->getParent());
                    $opinionTypes[$key] = $type;
                }
            }
        }

        /** @var array<string, Opinion> $existingOpinions */
        $existingOpinions = [];
        if ($consultationStep && !empty($opinionTitles)) {
            $allConsultations = $consultationStep->getConsultations()->toArray();
            $opinions = $this->opinionRepository->findBy(criteria: [
                'consultation' => $allConsultations,
                'title' => array_keys(array: $opinionTitles),
            ]);
            foreach ($opinions as $opinion) {
                \assert(assertion: $opinion instanceof Opinion);
                $key = $opinion->getTitle() . '|' . $opinion->getConsultation()->getId();
                $existingOpinions[$key] = $opinion;
            }
        }

        $output->writeln(messages: sprintf(
            '<info>Loaded: %d projects, %d consultations, %d opinion types, %d existing opinions</info>',
            \count(value: $projects),
            \count(value: $consultations),
            \count(value: $opinionTypes),
            \count(value: $existingOpinions)
        ));

        return [
            'projects' => $projects,
            'consultations' => $consultations,
            'opinionTypes' => $opinionTypes,
            'existingOpinions' => $existingOpinions,
        ];
    }

    private function getOpinionTypeCacheKey(string $title, Consultation $consultation, ?OpinionType $parent): string
    {
        return $title . '|' . $consultation->getId() . '|' . ($parent?->getId() ?? 'null');
    }

    /**
     * @param array<string, Project> $projectsCache
     */
    private function getOrCreateProjectCached(
        string $title,
        User $user,
        array &$projectsCache,
        OutputInterface $output
    ): Project {
        if (isset($projectsCache[$title])) {
            return $projectsCache[$title];
        }

        $output->writeln(messages: "<info>Creating new project: {$title}</info>");
        $project = new Project();
        $project->setTitle(title: $title);
        $project->setOwner(owner: $user);

        $this->em->persist($project);

        $projectsCache[$title] = $project;

        return $project;
    }

    private function getOrCreateConsultationStepForProjectCached(
        string $title,
        Project $project,
        OutputInterface $output
    ): ConsultationStep {
        $existingSteps = $project->getSteps();
        foreach ($existingSteps as $projectAbstractStep) {
            $step = $projectAbstractStep->getStep();
            if ($step instanceof ConsultationStep && $step->getTitle() === $title) {
                return $step;
            }
        }

        $output->writeln(messages: "<info>Creating new consultation step: {$title} for project: {$project->getTitle()}</info>");

        // Calculate position: get the max position + 1
        $maxPosition = 0;
        foreach ($project->getSteps() as $projectAbstractStep) {
            $position = $projectAbstractStep->getPosition();
            if ($position > $maxPosition) {
                $maxPosition = $position;
            }
        }

        $consultationStep = new ConsultationStep();
        $consultationStep->setTitle(title: $title);
        $consultationStep->setLabel(label: $title);
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setTimeless(timeless: true);

        $projectAbstractStep = new ProjectAbstractStep();
        $projectAbstractStep->setProject(project: $project);
        $projectAbstractStep->setStep(step: $consultationStep);
        $projectAbstractStep->setPosition(position: $maxPosition + 1);

        $this->em->persist($consultationStep);
        $this->em->persist($projectAbstractStep);

        return $consultationStep;
    }

    /**
     * @param array<int, mixed>           $rowData
     * @param array<string, Consultation> $consultationsCache
     */
    private function determineConsultationCached(
        array $rowData,
        ?ConsultationStep $consultationStep,
        ?Consultation $defaultConsultation,
        array &$consultationsCache,
        OutputInterface $output
    ): Consultation {
        $consultationTitle = $this->extractConsultationTitle(rowData: $rowData);

        if ($consultationTitle) {
            return $this->getOrCreateConsultationCached(title: $consultationTitle, consultationStep: $consultationStep, consultationsCache: $consultationsCache, output: $output);
        }

        if ($defaultConsultation) {
            return $defaultConsultation;
        }

        $defaultTitle = $consultationStep
            ? "Default Consultation for {$consultationStep->getTitle()}"
            : 'Default Consultation';

        $output->writeln(messages: "<comment>No consultation specified. Creating: {$defaultTitle}</comment>");

        return $this->getOrCreateConsultationCached(title: $defaultTitle, consultationStep: $consultationStep, consultationsCache: $consultationsCache, output: $output);
    }

    /**
     * @param array<string, Consultation> $consultationsCache
     */
    private function getOrCreateConsultationCached(
        string $title,
        ?ConsultationStep $consultationStep,
        array &$consultationsCache,
        OutputInterface $output
    ): Consultation {
        $cacheKey = $title . '|' . ($consultationStep?->getId() ?? 'null');

        if (isset($consultationsCache[$cacheKey])) {
            return $consultationsCache[$cacheKey];
        }

        $stepInfo = $consultationStep ? " (tied to step: {$consultationStep->getTitle()})" : ' (not tied to any step)';
        $output->writeln(messages: "<info>Creating new consultation: {$title}{$stepInfo}</info>");

        $consultation = new Consultation();
        $consultation->setTitle(title: $title);
        if ($consultationStep) {
            $consultation->setStep(step: $consultationStep);
        }

        $this->em->persist($consultation);

        $consultationsCache[$cacheKey] = $consultation;

        return $consultation;
    }

    /**
     * @param array<string, OpinionType> $opinionTypesCache
     */
    private function getOrCreateOpinionTypeCached(
        string $path,
        Consultation $consultation,
        ?string $sectionDescription,
        array &$opinionTypesCache,
        OutputInterface $output
    ): OpinionType {
        $pathParts = [];

        foreach (explode(separator: '|', string: $path) as $key => $value) {
            $pathParts[$key] = \trim(string: $value);
        }
        $parentOpinionType = null;

        foreach ($pathParts as $index => $title) {
            $isRootLevel = 0 === $index;
            $cacheKey = $this->getOpinionTypeCacheKey(title: $title, consultation: $consultation, parent: $parentOpinionType);

            $opinionType = $opinionTypesCache[$cacheKey] ?? null;

            if (!$opinionType) {
                $opinionType = $this->findOpinionType(title: $title, consultation: $consultation, parent: $parentOpinionType, isRootLevel: $isRootLevel);
            }

            if (!$opinionType) {
                $opinionType = $this->createOpinionTypeCached(title: $title, consultation: $consultation, parent: $parentOpinionType, position: $index + 1, output: $output);
                $opinionTypesCache[$cacheKey] = $opinionType;
            } elseif ($this->shouldDisableAsParent(opinionType: $opinionType, parent: $parentOpinionType)) {
                $this->disableOpinionTypeCached(opinionType: $opinionType, output: $output);
            }

            // Set description on the first (root) opinion type if provided
            if (0 === $index && null !== $sectionDescription && $opinionType->getDescription() !== $sectionDescription) {
                $output->writeln(messages: "<info>Setting description for section: {$title}</info>");
                $opinionType->setDescription(description: $sectionDescription);
                $this->em->persist($opinionType);
            }

            $parentOpinionType = $opinionType;
        }

        return $parentOpinionType;
    }

    private function createOpinionTypeCached(
        string $title,
        Consultation $consultation,
        ?OpinionType $parent,
        int $position,
        OutputInterface $output
    ): OpinionType {
        $parentInfo = $parent ? " (child of {$parent->getTitle()})" : '';
        $output->writeln(messages: "<info>Creating opinion type: {$title}{$parentInfo}</info>");

        $opinionType = new OpinionType();
        $opinionType->setTitle(title: $title);
        $opinionType->setConsultation(consultation: $consultation);
        $opinionType->setPosition(position: $position);
        $opinionType->setColor(color: 'blue');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);

        if ($parent) {
            $opinionType->setParent(parent: $parent);
            $this->disableParentIfEnabledCached(parent: $parent, output: $output);
        }

        $this->em->persist($opinionType);

        return $opinionType;
    }

    private function disableParentIfEnabledCached(OpinionType $parent, OutputInterface $output): void
    {
        if ($parent->getIsEnabled()) {
            $this->disableOpinionTypeCached(opinionType: $parent, output: $output);
        }
    }

    private function disableOpinionTypeCached(OpinionType $opinionType, OutputInterface $output): void
    {
        $output->writeln(messages: "<comment>Disabling: {$opinionType->getTitle()} (has children)</comment>");
        $opinionType->setIsEnabled(isEnabled: false);
        $this->em->persist($opinionType);
        // Don't flush here - batch flush will handle it
    }

    /**
     * @param array<int, mixed>      $rowData
     * @param array<string, Opinion> $existingOpinionsCache
     */
    private function createOrUpdateOpinionCached(
        array $rowData,
        Consultation $consultation,
        OpinionType $opinionType,
        User $user,
        int $position,
        InputInterface $input,
        array &$existingOpinionsCache,
        OutputInterface $output
    ): int {
        $opinionTitle = $rowData[0];
        $opinionBody = $rowData[2];

        $cacheKey = $opinionTitle . '|' . $consultation->getId();
        $existingOpinion = $existingOpinionsCache[$cacheKey] ?? null;

        if ($existingOpinion instanceof Opinion && !$input->getOption(name: 'force')) {
            $this->displayError(
                output: $output,
                message: "Opinion \"{$opinionTitle}\" already exists. Use --force to overwrite."
            );

            return Command::FAILURE;
        }

        $opinion = $existingOpinion instanceof Opinion ? $existingOpinion : new Opinion();
        $opinion->setTitle(title: $opinionTitle);
        $opinion->setBody(body: $opinionBody);
        $opinion->setConsultation(consultation: $consultation);
        $opinion->setOpinionType(OpinionType: $opinionType);
        $opinion->setAuthor(author: $user);
        $opinion->setPosition(position: $position);
        $opinion->setPublishedAt(publishedAt: new \DateTime());

        if ($input->getOption(name: 'pinned')) {
            $opinion->setPinned(pinned: true);
        }

        $this->em->persist($opinion);

        // Update cache with the opinion
        $existingOpinionsCache[$cacheKey] = $opinion;

        return Command::SUCCESS;
    }

    /**
     * @param array<int, mixed> $rowData
     */
    private function extractConsultationTitle(array $rowData): ?string
    {
        if (!isset($rowData[3])) {
            return null;
        }

        $title = trim(string: (string) $rowData[3]);

        return '' !== $title ? $title : null;
    }

    /**
     * @param array<int, mixed> $rowData
     */
    private function extractSectionDescription(array $rowData): ?string
    {
        if (!isset($rowData[4])) {
            return null;
        }

        $description = trim(string: (string) $rowData[4]);

        return '' !== $description ? $description : null;
    }

    /**
     * @param array<int, mixed> $rowData
     */
    private function extractProjectTitle(array $rowData): ?string
    {
        if (!isset($rowData[5])) {
            return null;
        }

        $title = trim(string: (string) $rowData[5]);

        return '' !== $title ? $title : null;
    }

    /**
     * @param array<int, mixed> $rowData
     */
    private function extractStepTitle(array $rowData): ?string
    {
        if (!isset($rowData[6])) {
            return null;
        }

        $title = trim(string: (string) $rowData[6]);

        return '' !== $title ? $title : null;
    }

    private function displayError(OutputInterface $output, string $message): void
    {
        $output->writeln(messages: "<error>{$message}</error>");
        $output->writeln(messages: '<error>Import cancelled. No opinion created.</error>');
    }

    private function displaySuccess(OutputInterface $output, int $count): void
    {
        $output->writeln(messages: '');
        $output->writeln(messages: "<info>{$count} opinions successfully created.</info>");
    }

    private function findOpinionType(
        string $title,
        Consultation $consultation,
        ?OpinionType $parent,
        bool $isRootLevel
    ): ?OpinionType {
        return match ($isRootLevel) {
            true => $this->opinionTypeRepository->findOneBy(criteria: [
                'title' => $title,
                'parent' => null,
                'consultation' => $consultation,
            ]),
            false => $this->opinionTypeRepository->findOneBy(criteria: [
                'title' => $title,
                'parent' => $parent,
            ]),
        };
    }

    private function shouldDisableAsParent(?OpinionType $opinionType, ?OpinionType $parent): bool
    {
        return null !== $parent && true === $opinionType?->getIsEnabled();
    }
}
