<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'capco:feature-flag-fix-issue-1714',
    description: 'This is a one-shot command that will enable some feature flags in prod.',
)]
class FeatureFlagFixIssue17714Command extends Command
{
    public function __construct(private readonly Manager $featureFlagManager)
    {
        parent::__construct();
    }

    protected function configure(): void {}

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        $io->title(message: 'Activation des feature flags');

        try {
            // GÉNÉRAL
            // Utilisateurs
            $this->featureFlagManager->activate(name: Manager::noindex_on_profiles); // Balise "noindex" sur les profils

            // PERSONNALISATION
            // Affichage
            $this->featureFlagManager->activate(name: Manager::display_pictures_in_event_list); // Illustrations vignettes évènements

            // Contenus
            $this->featureFlagManager->activate(name: Manager::blog); // Actualités
            $this->featureFlagManager->activate(name: Manager::calendar); // Évènements
            $this->featureFlagManager->activate(name: Manager::themes); // Thèmes

            // APPLICATIONS ET OUTILS
            // Dépôt
            $this->featureFlagManager->activate(name: Manager::districts); // Zone géographique
            $this->featureFlagManager->activate(name: Manager::votes_min); // Modalités de votes avancés

            // Questionnaire
            $this->featureFlagManager->activate(name: Manager::questionnaire_result); // Résultats des questionnaires

            // Consultation
            $this->featureFlagManager->activate(name: Manager::consultation_plan); // Plan de la consultation
            $this->featureFlagManager->activate(name: Manager::versions); // Amendements
            $this->featureFlagManager->activate(name: Manager::multi_consultations); // Multi consultations

            // Services externes
            $this->featureFlagManager->activate(name: Manager::twilio); // Twilio

            // Outil d’emailing
            $this->featureFlagManager->activate(name: Manager::emailing_group); // Groupes

            // INFRASTRUCTURE
            // Développeur
            $this->featureFlagManager->activate(name: Manager::sentry_log); // Sentry
            $this->featureFlagManager->activate(name: Manager::report_browers_errors_to_sentry); // Envoyer les erreurs JS des visiteurs à Sentry
            $this->featureFlagManager->activate(name: Manager::analytics_page); // Dashboard
            $this->featureFlagManager->activate(name: Manager::emailing); // Outil d’emailing
            $this->featureFlagManager->activate(name: Manager::emailing_parameters); // Paramétrage de l'envoi des emails
            $this->featureFlagManager->activate(name: Manager::import_proposals); // Import de propositions
            $this->featureFlagManager->activate(name: Manager::proposal_revisions); // Révision des propositions
            $this->featureFlagManager->activate(name: Manager::paper_vote); // Vote papier
        } catch (\Throwable $exception) {
            $io->error(message: $exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(message: 'Terminé');

        return Command::SUCCESS;
    }
}
