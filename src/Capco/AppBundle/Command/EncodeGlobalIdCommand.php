<?php

namespace Capco\AppBundle\Command;

use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class EncodeGlobalIdCommand extends Command
{
    protected static $defaultName = 'global-id:encode';

    protected function configure()
    {
        $this->setDescription(description: 'Get a Global ID.')
            ->addArgument(name: 'type', mode: InputArgument::REQUIRED, description: 'The type')
            ->addArgument(name: 'id', mode: InputArgument::REQUIRED, description: 'The ID')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $availableTypes = [
            'Questionnaire',
            'User',
            'Consultation',
            'Event',
            'Requirement',
            'Proposal',
            'Project',
            'CollectStep',
            'SelectionStep',
            'Question',
            'Reply',
            'Comment',
            'QuestionChoice',
            'Source',
        ];
        $type = $input->getArgument(name: 'type');
        if (!\in_array(needle: $type, haystack: $availableTypes)) {
            $output->writeln(messages: '<comment>Unknown type : ' . $type . '</comment>');
            $output->writeln(messages: '<comment>You may need to add it to the list ?</comment>');
        }

        $id = $input->getArgument(name: 'id');

        $output->writeln(messages: '<info>' . GlobalId::toGlobalId(type: $type, id: $id) . '</info>');

        return 0;
    }
}
