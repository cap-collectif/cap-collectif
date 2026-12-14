<?php

namespace Capco\AppBundle\Command\Elasticsearch;

use Capco\AppBundle\Elasticsearch\IndexBuilder;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

class CreateAnalyticsTestIndexCommand extends Command
{
    public function __construct(
        string $name,
        private readonly IndexBuilder $indexManager
    ) {
        parent::__construct(name: $name);
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:es:create-analytics-test-index')->setDescription(
            description: 'Create the Elasticsearch analytics test index.'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $output->writeln(messages: ['Creating analytics_test index...']);
        $mapping = Yaml::parse(input: file_get_contents(filename: __DIR__ . '/config/mapping.yaml'));
        $index = $this->indexManager->getClient()->getIndex(name: 'analytics_test');
        if ($index->exists()) {
            throw new \RuntimeException(message: sprintf('Index %s is already created, something is wrong.', $index->getName()));
        }
        $index->create(args: $mapping);
        $output->writeln(messages: ['Index created. Indexing documents...']);
        $logs = json_decode(
            json: file_get_contents(filename: __DIR__ . '/config/logs.json'),
            associative: true,
            depth: 512,
            flags: \JSON_THROW_ON_ERROR
        );
        $progressBar = new ProgressBar(output: $output, max: \count(value: $logs));
        $params = [];
        $progressBar->start();
        foreach ($logs as $log) {
            $params[] = ['index' => ['_index' => 'analytics_test', '_id' => $log['rayID']]];
            $params[] = $log;
            $progressBar->advance();
        }

        $bulkRequest = $this->indexManager->getClient()->bulk(params: $params);
        if ($bulkRequest->getError()) {
            $output->writeln(messages: ['An error occured when indexing documents.']);

            return 1;
        }
        $progressBar->finish();
        $output->writeln(messages: [\PHP_EOL . 'Documents are indexed.']);

        return 0;
    }
}
