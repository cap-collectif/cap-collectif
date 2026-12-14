<?php

namespace Capco\AppBundle\Command\Elasticsearch;

use Capco\AppBundle\Elasticsearch\Client;
use Capco\AppBundle\Elasticsearch\IndexBuilder;
use Capco\AppBundle\Elasticsearch\Indexer;
use Elastica\Cluster;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class MarkAsLiveIndexCommand extends Command
{
    protected static $defaultName = 'capco:es:set-live-index';

    public function __construct(
        protected IndexBuilder $indexManager,
        protected Indexer $indexer,
        private readonly Client $client,
        private readonly Cluster $cluster
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription(description: 'Set the Elasticsearch Index LIVE.')
            ->setDefinition(
                definition: new InputDefinition(
                    definition: [
                        new InputArgument(name: 'index', mode: InputArgument::REQUIRED, description: 'Index to mark as LIVE'),
                        new InputOption(name: 'isJustCreated', shortcut: null, mode: InputOption::VALUE_NONE),
                    ]
                )
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $indexNameToMarkAsLive = $input->getArgument(name: 'index');

        if (!\in_array(needle: $indexNameToMarkAsLive, haystack: $this->cluster->getIndexNames()) && !$input->getOption(name: 'isJustCreated')) {
            throw new \RuntimeException(
                message: sprintf('Index Name %s does not exist.', $indexNameToMarkAsLive)
            );
        }

        $indexToMarkAsLive = $this->client->getIndex(name: $indexNameToMarkAsLive);
        $this->indexManager->markAsLive(index: $indexToMarkAsLive);
        $output->writeln(messages: ["<info>Index {$indexToMarkAsLive->getName()} mark as LIVE!</info>"]);

        return 0;
    }
}
