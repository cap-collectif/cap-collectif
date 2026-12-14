<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Manager\AnalysisConfigurationManager;
use Capco\AppBundle\Repository\AnalysisConfigurationRepository;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ProcessingProposalCommand extends Command
{
    final public const MESSAGE_YES = 'yes';
    protected static $defaultName = 'capco:process_proposals';

    public function __construct(
        private readonly AnalysisConfigurationManager $analysisConfigurationManager,
        private readonly Manager $toggle,
        private readonly AnalysisConfigurationRepository $analysisConfigurationRepository
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:process_proposals')
            ->setDescription(description: 'A method to update a proposal\'s state')
            ->addOption(
                name: 'time',
                shortcut: 't',
                mode: InputOption::VALUE_OPTIONAL,
                description: '/!\ Should be used for CI only /!\ .The relative time you want to change
                 the proposal\'s. state'
            )
            ->addOption(
                name: 'message',
                shortcut: 'm',
                mode: InputOption::VALUE_OPTIONAL,
                description: 'The message option is used to know if a message should be sent using RabbitMQ',
                default: self::MESSAGE_YES
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $count = 0;
        $time = $input->getOption(name: 'time');
        $shouldSendMessage = $input->getOption(name: 'message');
        $sendMessage = self::MESSAGE_YES === $shouldSendMessage;
        $time = \DateTime::createFromFormat(format: 'Y-m-d H:i:s', datetime: $time ?: date(format: 'Y-m-d H:i:s'));

        // We get all analysis configurations within a two hour interval before the given time.
        // AnalysisConfiguration exposes the application date of a proposal selection as "effectiveDate"
        /** @var AnalysisConfiguration[] $unprocessedAnalysisConfig */
        $unprocessedAnalysisConfig = $this->analysisConfigurationRepository->findNotProcessedAnalysisConfiguration(
            to: $time
        );

        foreach ($unprocessedAnalysisConfig as $analysisConfig) {
            $count += $this->analysisConfigurationManager->processAnalysisConfiguration(
                config: $analysisConfig,
                sendMessage: $sendMessage
            );
        }

        $output->write(messages: "{$count} proposals have been processed.", newline: true);

        return 0;
    }
}
