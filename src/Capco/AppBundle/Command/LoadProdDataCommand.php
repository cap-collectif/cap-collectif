<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\DataFixtures\ORM\FixtureGroupSelection;
use Capco\AppBundle\Entity\AppendixType;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\ArgumentVote;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\ContactForm\ContactForm;
use Capco\AppBundle\Entity\Context;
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
use Capco\AppBundle\Entity\PostComment;
use Capco\AppBundle\Entity\ProgressStep;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectType;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalSelectionVote;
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
use Capco\AppBundle\Entity\SSO\FranceConnectSSOConfiguration;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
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
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Entity\UserType;
use Doctrine\ORM\Id\AssignedGenerator;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class LoadProdDataCommand extends Command
{
    public function __construct(
        string $name,
        private readonly ManagerRegistry $doctrine
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:load-prod-data')
            ->setDescription(description: 'A bunch of fixtures to start using the application')
            ->addOption(
                name: 'force',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to force the rebuild'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$input->getOption(name: 'force')) {
            $output->writeln(
                messages: 'This command will add some demo data in your project, if you\'re sure that you want those data, go ahead and add --force'
            );
            $output->writeln(messages: 'Please set the --force option to run this command');

            return;
        }
        $env = $input->getOption(name: 'env');
        $this->loadFixtures(output: $output, env: $env);
        $this->loadToggles(output: $output, env: $env);

        $output->writeln(messages: 'Load prod data completed');

        return 0;
    }

    protected function loadFixtures(OutputInterface $output, string $env = 'dev')
    {
        $manager = $this->doctrine->getManager();
        $classesDev = [
            Media::class,
            Argument::class,
            RegistrationForm::class,
            User::class,
            UserType::class,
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
            MultipleChoiceQuestion::class,
            MediaQuestion::class,
            SectionQuestion::class,
            QuestionChoice::class,
            UserArchive::class,
            Requirement::class,
            Reporting::class,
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
            FranceConnectSSOConfiguration::class,
            Oauth2SSOConfiguration::class,
        ];

        $classesProd = [Context::class];
        $classes = 'prod' === $env ? $classesProd : $classesDev;
        foreach ($classes as $class) {
            /** @var ClassMetadata $metadata */
            $metadata = $manager->getClassMetaData(className: $class);
            $metadata->setIdGeneratorType(generatorType: ClassMetadata::GENERATOR_TYPE_NONE);
            $metadata->setIdGenerator(generator: new AssignedGenerator());
        }
        $this->runCommands(
            commands: [
                'doctrine:fixtures:load' => ['--group' => [FixtureGroupSelection::forEnvironment(environment: $env)]],
            ],
            output: $output
        );
        $this->translateBaseParameters(output: $output);
    }

    protected function loadToggles(OutputInterface $output, string $env = 'dev')
    {
        $command = $this->getApplication()->find(name: 'capco:reset-feature-flags');
        $input = new ArrayInput(parameters: [
            '--force' => true,
            '--env' => $env,
        ]);
        $input->setInteractive(interactive: false);
        $command->run(input: $input, output: $output);
    }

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

    private function runCommands(array $commands, $output): void
    {
        foreach ($commands as $key => $value) {
            $input = new ArrayInput(parameters: $value);
            $input->setInteractive(interactive: false);
            $this->getApplication()
                ->find(name: $key)
                ->run(input: $input, output: $output)
            ;
        }
    }
}
