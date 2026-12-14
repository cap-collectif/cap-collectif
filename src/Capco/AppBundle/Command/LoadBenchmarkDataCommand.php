<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Sluggable\SluggableListener;
use Doctrine\ORM\EntityManagerInterface;
use Gedmo\Timestampable\TimestampableListener;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class LoadBenchmarkDataCommand extends Command
{
    protected static $defaultName = 'capco:load-benchmark-data';

    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setDescription(description: 'A bunch of fixtures to benchmark the application')->addOption(
            name: 'force',
            shortcut: false,
            mode: InputOption::VALUE_NONE,
            description: 'set the --force option to run this command'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$input->getOption(name: 'force')) {
            $output->writeln(
                messages: 'This command will clear your database and populate it with lots of data, if you\'re sure that you want those data, go ahead and add --force'
            );
            $output->writeln(messages: 'Please set the --force option to run this command');

            return 0;
        }

        $this->disableListeners(output: $output, whitelist: [
            TimestampableListener::class,
            SluggableListener::class,
        ]);

        $this->loadFixtures(output: $output);

        $output->writeln(messages: '<info>Database loaded !</info>');

        return 0;
    }

    protected function loadFixtures(OutputInterface $output)
    {
        $command = $this->getApplication()->find(name: 'hautelook:fixtures:load');
        $input = new ArrayInput(parameters: [
            '-e' => 'benchmark',
            '--append' => true,
            '--no-bundles' => true,
        ]);
        $input->setInteractive(interactive: false);
        $command->run(input: $input, output: $output);
    }

    private function disableListeners(OutputInterface $output, array $whitelist): void
    {
        $eventManager = $this->entityManager->getEventManager();

        foreach ($eventManager->getListeners() as $event => $listeners) {
            foreach ($listeners as $key => $listener) {
                if (\is_string(value: $listener) || \in_array(needle: $listener::class, haystack: $whitelist, strict: true)) {
                    continue;
                }
                if (method_exists(object_or_class: $listener, method: 'getSubscribedEvents')) {
                    $eventManager->removeEventListener(events: $listener->getSubscribedEvents(), listener: $listener);
                    $output->writeln(messages: 'Disabled <info>' . $listener::class . '</info>');
                }
            }
        }
    }
}
