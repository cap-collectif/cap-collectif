<?php

namespace Capco\AppBundle\Command\FeatureToggle;

use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ListCommand extends Command
{
    public $force;

    public function __construct(
        private readonly ContainerInterface $container
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:toggle:list')->setDescription(description: 'Show a list of all feature toggles');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $style = new SymfonyStyle(input: $input, output: $output);
        $toggleManager = $this->getContainer()->get(id: Manager::class);
        $list = $toggleManager->all();
        array_walk(array: $list, callback: function (&$value, $name) {
            $value = [$name, $value ? 'Yes' : 'No'];
        });

        $style->table(headers: ['Name', 'Is Active?'], rows: $list);

        return 0;
    }

    private function getContainer(): ContainerInterface
    {
        return $this->container;
    }
}
