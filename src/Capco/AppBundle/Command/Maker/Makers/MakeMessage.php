<?php

namespace Capco\AppBundle\Command\Maker\Makers;

use Capco\AppBundle\Command\Maker\AbstractMaker;
use Capco\AppBundle\Utils\Text;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class MakeMessage extends AbstractMaker
{
    protected $type;
    protected $subject;
    protected $content;
    protected $templateVars;
    protected $subjectVars;

    public function getTemplate(): string
    {
        return self::TEMPLATE_PATH . '/Message.tpl.php';
    }

    public function getOutputDirectory(): string
    {
        return $this->getSourcePath() . '/Capco/AppBundle/Mailer/Message';
    }

    /**
     * @return array<string, mixed>
     */
    public function getTemplateVars(): array
    {
        return [
            'command_class_name' => $this->className,
            'command_entity_name' => $this->entity ? $this->entity->getShortName() : null,
            'command_entity_name_camelCase' => $this->entity
                ? Text::camelCase(str: $this->entity->getShortName())
                : null,
            'command_related_entity_fqcn' => $this->entity ? $this->entity->getName() : null,
            'command_message_type' => $this->type,
            'command_subject_template' => $this->subject,
            'command_content_template' => $this->content,
            'command_template_vars' => $this->templateVars,
            'command_subject_vars' => $this->subjectVars,
            'command_is_twig_template' => str_contains(haystack: (string) $this->content, needle: '.twig'),
        ];
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:make:message')->setDescription(
            description: 'Generate a message for notifications'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $messageTypes = ['External', 'Admin', 'Moderator', 'Default', 'ExternalContact'];
        $this->entity = $this->askEntity(
            input: $input,
            output: $output,
            questionLabel: 'Please type the related entity of your message <info>(e.g Proposal)</info>',
            nullable: true
        );

        $this->className = $this->askSimpleQuestion(
            input: $input,
            output: $output,
            questionLabel: 'Please type your message name <info>(e.g '
                . ($this->entity ? $this->entity->getShortName() : 'Proposal')
                . 'Create)</info>'
        );
        $this->className = str_replace(search: 'Message', replace: '', subject: $this->className);
        $this->className .= 'Message';
        $this->type = $this->askChoiceQuestion(
            input: $input,
            output: $output,
            questionLabel: 'Please select your message type <info>(defaults to External</info>)',
            choices: $messageTypes,
            default: 'External',
            autocompleteValues: $messageTypes
        );
        $this->type .= 'Message';
        $this->subject = $this->askSimpleQuestion(
            input: $input,
            output: $output,
            questionLabel: 'Please type the translation key of the message subject'
        );
        $this->content = $this->askSimpleQuestion(
            input: $input,
            output: $output,
            questionLabel: 'Please type the translation key of the message content'
        );

        $this->subjectVars = $this->askQuestionWithArrayResponse(
            input: $input,
            output: $output,
            questionLabel: 'Please type the names of the variables in the subject <info>(comma-separated list)</info>'
        );
        $this->templateVars = $this->askQuestionWithArrayResponse(
            input: $input,
            output: $output,
            questionLabel: 'Please type the names of the variables in the content <info>(comma-separated list)</info>'
        );

        $path = $this->makeFile();

        $output->writeln(messages: '<info>File successfully written at ' . realpath(path: $path) . '</info>');

        return 0;
    }
}
