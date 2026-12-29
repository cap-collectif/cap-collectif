<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\DataFixtures\ORM\FixtureGroupSelection;
use Capco\AppBundle\DataFixtures\Processor\ProgressBarProcessor;
use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Entity\AppendixType;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\ArgumentVote;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\CommentVote;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\ContactForm\ContactForm;
use Capco\AppBundle\Entity\Context;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArgumentVote;
use Capco\AppBundle\Entity\Debate\DebateArticle;
use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventComment;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\LogicJump;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\MultipleChoiceQuestionLogicJumpCondition;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionAppendix;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\OpinionVersionVote;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostComment;
use Capco\AppBundle\Entity\ProgressStep;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectType;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalAssessment;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Entity\ProposalDecision;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\ProposalSocialNetworks;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\SectionQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\RegistrationForm;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Entity\SourceCategory;
use Capco\AppBundle\Entity\SourceVote;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Entity\Steps\PresentationStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\RankingStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Entity\Styles\BackgroundStyle;
use Capco\AppBundle\Entity\Styles\BorderStyle;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Entity\UserArchive;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Entity\UserInviteEmailMessage;
use Capco\AppBundle\EventListener\DebateArticleListener;
use Capco\AppBundle\EventListener\QuestionnaireSubscriber;
use Capco\AppBundle\EventListener\UserInviteEmailMessageListener;
use Capco\AppBundle\GraphQL\DataLoader\Project\ProjectProposalsDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalCurrentVotableStepDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Step\CollectStep\CollectStepContributorCountDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Step\StepContributionsDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Step\StepPointsVotesCountDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\Step\StepVotesCountDataLoader;
use Capco\AppBundle\Manager\MediaManager;
use Capco\AppBundle\Publishable\DoctrineListener;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Entity\UserType;
use Doctrine\Common\EventManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\AssignedGenerator;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\ClassMetadataInfo;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\Mapping\MappingException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;

#[AsCommand(
    name: 'capco:reinit',
    description: 'Reinit the application data',
)]
class ReinitCommand extends Command
{
    final public const ENTITIES_WITH_LISTENERS = [
        UserInvite::class,
        DebateArticle::class,
        UserInviteEmailMessage::class,
    ];
    final public const LISTENERS_TO_DISABLE = [
        UserInviteEmailMessageListener::class,
        DebateArticleListener::class,
    ];
    private string $env;
    private readonly EventManager $eventManager;

    private SymfonyStyle $io;

    public function __construct(
        private readonly ManagerRegistry $doctrine,
        private readonly EntityManagerInterface $em,
        private readonly ProgressBarProcessor $progressBarProcessor,
        private readonly DoctrineListener $publishableListener,
        private readonly ElasticsearchDoctrineListener $elasticsearchListener,
        private readonly QuestionnaireSubscriber $questionnaireSubscriber,
        private readonly StepContributionsDataLoader $stepContributionDataloader,
        private readonly ProposalFormProposalsDataLoader $proposalFormProposalsDataloader,
        private readonly CollectStepContributorCountDataLoader $collectStepContributorsDataloader,
        private readonly StepVotesCountDataLoader $stepVotesCountDataloader,
        private readonly StepPointsVotesCountDataLoader $stepPointsVotesCountDataLoader,
        private readonly ProjectProposalsDataLoader $projectProposalsDataloader,
        private readonly ProposalCurrentVotableStepDataLoader $projectCurrentVotableStepDataloader,
        private readonly Stopwatch $stopwatch,
        ?string $name = null,
    ) {
        parent::__construct(name: $name);
        $this->eventManager = $this->em->getEventManager();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                name: 'force',
                shortcut: null,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to force the rebuild'
            )
            ->addOption(
                name: 'migrate',
                shortcut: null,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to execute the migrations instead of creating schema'
            )
            ->addOption(
                name: 'no-toggles',
                shortcut: null,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to skip reseting feature flags'
            )
        ;
    }

    /**
     * @throws MappingException
     * @throws ExceptionInterface
     * @throws \ReflectionException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force')) {
            $this->io->error(message: 'Please set the --force option to run this command');

            return Command::FAILURE;
        }

        $this->stopwatch->start(name: 'reinit');

        $this->progressBarProcessor->setOutput(output: $output);

        $this->env = $input->getOption(name: 'env');

        $this->io->info(message: 'Droping database...');

        try {
            $this->dropDatabase(output: $output);
        } catch (\Throwable $e) {
            $this->io->error(message: 'Database could not be deleted: ' . $e->getMessage());
        }

        $this->io->info(message: 'Database is cleared !');
        $this->io->info(message: 'Disable event listeners…');

        $listeners = [
            $this->elasticsearchListener,
            $this->publishableListener,
            $this->questionnaireSubscriber,
        ];

        foreach ($listeners as $listener) {
            $this->eventManager->removeEventListener(events: $listener->getSubscribedEvents(), listener: $listener);
            $this->io->writeln(messages: sprintf('Disabled %s.', $listener::class));
        }

        foreach (self::ENTITIES_WITH_LISTENERS as $entity) {
            $metadata = $this->em->getMetadataFactory()->getMetadataFor(className: $entity);

            foreach ($metadata->entityListeners as $event => $listeners) {
                foreach ($listeners as $key => $listener) {
                    if (\in_array(needle: $listener['class'], haystack: self::LISTENERS_TO_DISABLE)) {
                        unset($listeners[$key]);
                        $this->io->writeln(messages: sprintf('Disabled %s.', $listener['class']));
                    }
                }
                $metadata->entityListeners[$event] = array_values(array: $listeners);
            }
            $this->em->getMetadataFactory()->setMetadataFor(className: $entity, class: $metadata);
        }

        $this->io->info(message: "Disable dataloader's cache…");

        // Disable some dataloader cache
        $dataloaders = [
            $this->stepContributionDataloader,
            $this->proposalFormProposalsDataloader,
            $this->collectStepContributorsDataloader,
            $this->stepVotesCountDataloader,
            $this->stepPointsVotesCountDataLoader,
            $this->projectProposalsDataloader,
            $this->projectCurrentVotableStepDataloader,
        ];
        foreach ($dataloaders as $dl) {
            $dl->disableCache();
            $this->io->writeln(messages: sprintf('Disabled %s.', $dl::class));
        }

        $this->createDatabase(output: $output);
        if ($input->getOption(name: 'migrate')) {
            $this->executeMigrations(output: $output);
        } else {
            $this->createSchema(output: $output);
            $this->mockMigrations(output: $output);
        }

        $this->loadFixtures(output: $output, env: $this->env);

        $this->io->info(message: 'Database is ready!');

        if (!$input->getOption(name: 'no-toggles')) {
            $this->loadToggles(output: $output);
        }
        $this->io->info(message: 'Redis is ready!');
        $this->em->clear();

        $this->recalculateCounters(output: $output);

        $this->io->info(message: 'Database counters are ready!');

        $this->populateElasticsearch(output: $output);

        $this->io->info(message: 'Elasticsearch is ready!');

        $event = $this->stopwatch->stop(name: 'reinit');
        $this->io->info(
            message: sprintf(
                'Total command duration: %ss. %s',
                floor(num: $event->getDuration() / 1000),
                MediaManager::formatBytes(bytes: $event->getMemory())
            )
        );

        return Command::SUCCESS;
    }

    /**
     * @throws ExceptionInterface
     */
    protected function createDatabase(OutputInterface $output): void
    {
        $this->stopwatch->start(name: 'createDatabase');
        $this->runCommands(
            commands: [
                'doctrine:database:create' => [],
                'doctrine:migration:sync-metadata-storage' => [],
            ],
            output: $output
        );
        $event = $this->stopwatch->stop(name: 'createDatabase');
        $this->io->info(message: sprintf('Creating database duration: %ss', $event->getDuration() / 1000));
    }

    /**
     * @throws ExceptionInterface
     */
    protected function createSchema(OutputInterface $output): void
    {
        $this->stopwatch->start(name: 'createSchema');
        $this->runCommands(
            commands: [
                'doctrine:schema:create' => [],
            ],
            output: $output
        );
        $event = $this->stopwatch->stop(name: 'createSchema');
        $this->io->info(message: sprintf('Creating database schema duration: %s.', $event->getDuration() / 1000));
    }

    /**
     * @throws ExceptionInterface
     */
    protected function dropDatabase(OutputInterface $output): void
    {
        $this->stopwatch->start(name: 'dropDatabase');
        $this->runCommands(
            commands: [
                'doctrine:database:drop' => ['--if-exists' => true, '--force' => true],
            ],
            output: $output
        );
        $event = $this->stopwatch->stop(name: 'dropDatabase');
        $this->io->info(message: sprintf('Dropping database duration: %s', $event->getDuration() / 1000));
    }

    /**
     * @throws ExceptionInterface
     */
    protected function loadFixtures(OutputInterface $output, string $env = 'dev'): void
    {
        $this->stopwatch->start(name: 'loadFixtures');

        if ('prod' !== $env) {
            $this->setDefaultLocale(output: $output);
        }

        $classesDev = [
            Media::class,
            Argument::class,
            RegistrationForm::class,
            User::class,
            UserType::class,
            Debate::class,
            DebateVote::class,
            DebateOpinion::class,
            DebateArgument::class,
            DebateArgumentVote::class,
            DebateStep::class,
            CollectStep::class,
            SelectionStep::class,
            ProposalForm::class,
            Questionnaire::class,
            OpinionVersion::class,
            ProposalDistrict::class,
            Status::class,
            ProposalCategory::class,
            SourceCategory::class,
            Proposal::class,
            Opinion::class,
            Reply::class,
            ProjectAbstractStep::class,
            Project::class,
            QuestionnaireStep::class,
            OtherStep::class,
            Consultation::class,
            ConsultationStep::class,
            Comment::class,
            ProposalComment::class,
            EventComment::class,
            GlobalDistrict::class,
            RankingStep::class,
            PresentationStep::class,
            Group::class,
            Theme::class,
            Source::class,
            SimpleQuestion::class,
            CommentVote::class,
            MultipleChoiceQuestion::class,
            MediaQuestion::class,
            SectionQuestion::class,
            QuestionChoice::class,
            UserArchive::class,
            Requirement::class,
            Reporting::class,
            OpinionVote::class,
            OpinionVersionVote::class,
            SourceVote::class,
            ProposalSelectionVote::class,
            ProposalCollectVote::class,
            ProjectType::class,
            ProgressStep::class,
            PostComment::class,
            OpinionType::class,
            OpinionAppendix::class,
            MultipleChoiceQuestionLogicJumpCondition::class,
            LogicJump::class,
            Event::class,
            ContactForm::class,
            BorderStyle::class,
            BackgroundStyle::class,
            ArgumentVote::class,
            AppendixType::class,
            Post::class,
            UserInvite::class,
            UserInviteEmailMessage::class,
            ProposalAnalysis::class,
            ProposalAssessment::class,
            ProposalDecision::class,
            ProposalSocialNetworks::class,
        ];

        $classesProd = [Context::class];
        $classes = 'prod' === $env ? $classesProd : $classesDev;
        foreach ($classes as $class) {
            /** @var ClassMetadata $metadata */
            $metadata = $this->doctrine->getManager()->getClassMetaData(className: $class);
            $metadata->setIdGeneratorType(generatorType: ClassMetadataInfo::GENERATOR_TYPE_NONE);
            $metadata->setIdGenerator(generator: new AssignedGenerator());
        }

        $this->runCommands(
            commands: [
                'doctrine:fixtures:load' => [
                    '--group' => [FixtureGroupSelection::forEnvironment(environment: $env)],
                    '--append' => true,
                ],
            ],
            output: $output
        );

        $this->translateBaseParameters(output: $output);

        $this->progressBarProcessor->finish();

        $event = $this->stopwatch->stop(name: 'loadFixtures');
        $this->io->info(message: sprintf('Loading fixtures duration: %s.', $event->getDuration() / 1000));
    }

    /**
     * @throws ExceptionInterface
     */
    protected function loadToggles(OutputInterface $output): void
    {
        $this->runCommands(
            commands: [
                'capco:reset-feature-flags' => [
                    '--force' => true,
                    '--env' => $this->env,
                ],
            ],
            output: $output
        );
    }

    /**
     * @throws ExceptionInterface
     */
    protected function recalculateCounters(OutputInterface $output): void
    {
        $this->runCommands(
            commands: [
                'capco:compute:users-counters' => ['--env' => $this->env, '--force' => true],
            ],
            output: $output
        );
    }

    /**
     * @throws ExceptionInterface
     */
    protected function populateElasticsearch(OutputInterface $output): void
    {
        // /!\ Do not use create --populate
        // Because for correct counters value we need to query ES
        $this->runCommands(
            commands: [
                'capco:es:clean' => ['--all' => true, '--no-debug' => true],
                'capco:es:create' => ['--quiet' => true, '--no-debug' => true],
                'capco:es:populate' => ['--quiet' => true, '--no-debug' => true],
                'capco:es:create-analytics-test-index' => ['--quiet' => true, '--no-debug' => true],
            ],
            output: $output
        );
    }

    /**
     * @throws ExceptionInterface
     */
    protected function executeMigrations(OutputInterface $output): void
    {
        $this->stopwatch->start(name: 'executeMigrations');

        $this->runCommands(
            commands: [
                'doctrine:migration:migrate' => ['--no-interaction' => true],
            ],
            output: $output
        );

        $event = $this->stopwatch->stop(name: 'executeMigrations');
        $this->io->info(message: sprintf('Adding migrations duration: %s.', $event->getDuration() / 1000));
    }

    /**
     * @throws ExceptionInterface
     */
    protected function mockMigrations(OutputInterface $output): void
    {
        $this->stopwatch->start(name: 'mockMigrations');
        $migrationOutput = new BufferedOutput(verbosity: $output->getVerbosity(), decorated: $output->isDecorated());

        try {
            $this->runCommands(
                commands: [
                    'doctrine:migration:version' => [
                        '--add' => true,
                        '--all' => true,
                        '--no-debug' => true,
                    ],
                ],
                output: $migrationOutput
            );
        } catch (\Throwable $exception) {
            $output->write(messages: $migrationOutput->fetch());

            throw $exception;
        }

        if ($output->isVerbose()) {
            $output->write(messages: $migrationOutput->fetch());
        }

        $event = $this->stopwatch->stop(name: 'mockMigrations');
        $this->io->info(message: sprintf('Migrations marked as executed without running migration SQL in %ss.', $event->getDuration() / 1000));
    }

    /**
     * @throws ExceptionInterface
     */
    private function setDefaultLocale(OutputInterface $output): void
    {
        $this->runCommands(
            commands: [
                'capco:reset:default-locale' => [
                    '--code' => 'fr-FR',
                    '--locale' => 'french',
                ],
            ],
            output: $output
        );
    }

    /**
     * @throws ExceptionInterface
     */
    private function translateBaseParameters(OutputInterface $output): void
    {
        $this->runCommands(
            commands: [
                'capco:reset:translate-parameters' => [
                    '--defaultLocale' => 'fr-FR',
                ],
            ],
            output: $output
        );
    }

    /**
     * @throws ExceptionInterface
     */
    private function runCommands(array $commands, mixed $output): void
    {
        foreach ($commands as $key => $value) {
            $input = new ArrayInput(parameters: $value);
            $input->setInteractive(interactive: false);
            $returnCode = $this->getApplication()
                ->find(name: $key)
                ->run(input: $input, output: $output)
            ;

            if (Command::SUCCESS !== $returnCode) {
                throw new \RuntimeException(message: 'Command' . $key . 'failed…', code: Command::FAILURE);
            }
        }
    }
}
