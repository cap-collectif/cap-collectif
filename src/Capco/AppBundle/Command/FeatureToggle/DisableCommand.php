<?php

namespace Capco\AppBundle\Command\FeatureToggle;

use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ContainerInterface;

class DisableCommand extends Command
{
    public $force;

    public function __construct(
        private readonly ContainerInterface $container
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:toggle:disable')
            ->setDescription(description: 'Disable a given feature toggle')
            ->addArgument(name: 'toggle', mode: InputArgument::REQUIRED, description: 'A feature toggle name to disable')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $style = new SymfonyStyle(input: $input, output: $output);
        $inputToggle = $input->getArgument(name: 'toggle');
        $toggleManager = $this->getContainer()->get(id: Manager::class);

        if (!$toggleManager->exists($inputToggle)) {
            $style->error(message: $inputToggle . ' feature toggle doesn\'t exist...');

            return 1;
        }

        if ($toggleManager->isActive($inputToggle)) {
            $toggleManager->deactivate($inputToggle);
            $style->success(message: $inputToggle . ' feature toggle is now disabled!');

            return 0;
        }

        $style->warning(message: $inputToggle . ' feature toggle is already disabled!');

        return 0;
    }

    private function getContainer(): ContainerInterface
    {
        return $this->container;
    }
}
