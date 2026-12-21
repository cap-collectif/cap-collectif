<?php

namespace Capco\AppBundle\Command\Migrations;

use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class MigrateThemesToCategoriesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ThemeRepository $themeRepository,
        private readonly ProposalRepository $proposalRepository,
        private readonly CollectStepRepository $collectStepRepository
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:migrate:theme-to-categories')
            ->setDescription(description: 'Transform all themes in category for a specified collect step.')
            ->addArgument(
                name: 'step',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the slug of the collect step you want to migrate'
            )
            ->addOption(
                name: 'force',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to force the migration'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$input->getOption(name: 'force')) {
            $output->writeln(
                messages: 'This command will permanently alter some data in your project, if you\'re sure you want to execute this migration, go ahead and add --force'
            );
            $output->writeln(messages: 'Please set the --force option to run this command');

            return 1;
        }

        return $this->migrate(input: $input, output: $output);
    }

    private function migrate(InputInterface $input, OutputInterface $output): int
    {
        $collectStepSlug = $input->getArgument(name: 'step');

        $collectStep = $this->collectStepRepository->findOneBy(criteria: [
            'slug' => $collectStepSlug,
        ]);
        if (!$collectStep || !($form = $collectStep->getProposalForm())) {
            $output->writeln(
                messages: '<error>Unknown collect step'
                    . $collectStepSlug
                    . '. Please provide an existing collect step slug that is linked to a proposal form.</error>'
            );
            $output->writeln(messages: '<error>Cancelled. No migration executed.</error>');

            return 1;
        }

        $count = 0;

        $themes = $this->themeRepository->findAll();

        foreach ($themes as $theme) {
            $proposals = $this->proposalRepository->findBy(criteria: [
                'proposalForm' => $form,
                'theme' => $theme,
            ]);
            if (\count(value: $proposals) > 0) {
                $category = new ProposalCategory();
                $category->setName(name: $theme->translate()->getTitle());
                $category->setForm(form: $form);
                $this->entityManager->persist($category);
                foreach ($proposals as $proposal) {
                    $proposal->setTheme(null);
                    $proposal->setCategory($category);
                }
                $this->entityManager->flush();
                ++$count;
            }
        }

        $form->setUsingThemes(false);
        $form->setUsingCategories(true);
        $form->setCategoryMandatory(true);
        $this->entityManager->flush();

        $output->writeln(messages: 'Migration executed, ' . $count . ' categories created.');

        return 0;
    }
}
