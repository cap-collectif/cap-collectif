<?php

namespace Capco\AppBundle\Command\Elasticsearch;

use Capco\AppBundle\Elasticsearch\IndexBuilder;
use Capco\AppBundle\Elasticsearch\Indexer;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class MigrateMappingCommand extends Command
{
    public function __construct(
        private readonly IndexBuilder $indexBuilder,
        private readonly Indexer $indexer,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:es:migrate')->setDescription(description: 'Migrate Elasticsearch mapping.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        $io->title(message: 'Elasticsearch Mapping Migrator');
        $io->text(message: '<info>Starting Elasticsearch mapping migration...</info>');

        try {
            $upToDateIndex = $this->indexBuilder->migrate(currentIndex: $this->indexer->getIndex(), params: [], output: $output);
            $this->indexBuilder->markAsLive(index: $upToDateIndex);
            $io->success(message: 'Migration has succeed. Bye !');

            return 1;
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());
            $io->error(message: 'The mapping migration failed.');

            return 0;
        }
    }
}
