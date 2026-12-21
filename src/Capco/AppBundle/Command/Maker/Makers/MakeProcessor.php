<?php

namespace Capco\AppBundle\Command\Maker\Makers;

use Capco\AppBundle\Command\Maker\AbstractMaker;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class MakeProcessor extends AbstractMaker
{
    public function getTemplate(): string
    {
        return self::TEMPLATE_PATH . '/Processor.tpl.php';
    }

    public function getOutputDirectory(): string
    {
        return $this->getSourcePath() . '/Capco/AppBundle/Processor';
    }

    /**
     * @return array<string, mixed>
     */
    public function getTemplateVars(): array
    {
        return [
            'command_class_name' => $this->className,
            'command_entity_name' => $this->entity ? $this->entity->getShortName() : null,
        ];
    }

    protected function configure()
    {
        $this->setName(name: 'capco:make:processor')
            ->setDescription(description: 'Generate a processor')
            ->addArgument(
                name: 'name',
                mode: InputArgument::REQUIRED,
                description: "The name of your processor. You don't need to put the suffix Processor, it will be automatically added."
            )
        ;
    }

    protected function interact(InputInterface $input, OutputInterface $output)
    {
        if (!$input->getArgument(name: 'name')) {
            $input->setArgument(
                name: 'name',
                value: $this->askSimpleQuestion(
                    input: $input,
                    output: $output,
                    questionLabel: 'Please specify the name of your processor. Note that Processor suffix will be automatically added. <info>(e.g ProposalCreate)</info>'
                )
            );
        }
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->className = $input->getArgument(name: 'name');
        $this->className = str_replace(search: 'Processor', replace: '', subject: (string) $this->className);
        $this->className .= 'Processor';

        $this->entity = $this->askEntity(
            input: $input,
            output: $output,
            questionLabel: 'Please type the related entity of your message <info>(e.g Proposal)</info>'
        );

        $path = $this->makeFile();

        $output->writeln(messages: '<info>File successfully written at ' . realpath(path: $path) . '</info>');

        return 0;
    }
}
