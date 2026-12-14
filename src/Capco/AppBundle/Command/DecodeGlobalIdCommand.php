<?php

namespace Capco\AppBundle\Command;

use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class DecodeGlobalIdCommand extends Command
{
    protected static $defaultName = 'global-id:decode';

    protected function configure()
    {
        $this->setDescription(description: 'Get a Global ID.')->addArgument(
            name: 'id',
            mode: InputArgument::REQUIRED,
            description: 'The Global ID'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $id = $input->getArgument(name: 'id');

        $output->writeln(messages: '<info>' . var_export(value: GlobalId::fromGlobalId(globalId: $id)) . '</info>');

        return 0;
    }
}
