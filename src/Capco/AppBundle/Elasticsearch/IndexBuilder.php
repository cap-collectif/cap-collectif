<?php

namespace Capco\AppBundle\Elasticsearch;

use Elastica\Client;
use Elastica\Cluster;
use Elastica\Index;
use Elastica\Reindex;
use Elastica\Request;
use Elastica\Response;
use Elastica\Task;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Handle index creation and manipulation.
 */
class IndexBuilder
{
    final public const PREFIX_INDEX = 'capco_';

    public function __construct(
        protected Client $client,
        private readonly Cluster $cluster,
        protected string $indexName
    ) {}

    /**
     * Return a new Index fully configured.
     */
    public function createIndex(): Index
    {
        $mapping = Yaml::parse(input: file_get_contents(filename: __DIR__ . '/mapping.yaml'));

        $index = $this->client->getIndex(name: $this->generateIndexName());

        if ($index->exists()) {
            throw new \RuntimeException(
                message: sprintf('Index %s is already created, something is wrong.', $index->getName())
            );
        }
        $index->create(args: $mapping);

        return $index;
    }

    public function migrate(
        Index $currentIndex,
        array $params = [],
        ?OutputInterface $output = null
    ): Index {
        $newIndex = $this->createIndex();

        $reindex = new Reindex(oldIndex: $currentIndex, newIndex: $newIndex, params: $params);
        $reindex->setWaitForCompletion(value: Reindex::WAIT_FOR_COMPLETION_FALSE);

        $response = $reindex->run();

        if ($response->isOk()) {
            $taskId = $response->getData()['task'];

            $task = new Task(client: $this->client, id: $taskId);
            $progressBar = new ProgressBar(output: $output, max: 50);

            while (false === $task->isCompleted()) {
                $progressBar->advance(step: 3);
                sleep(seconds: 1); // Migrate of an index is not a production critical operation, sleep is ok.
                $task->refresh();
            }

            $progressBar->finish();

            return $newIndex;
        }

        throw new \RuntimeException(message: sprintf('Reindex call failed. %s', $response->getError()));
    }

    public function generateIndexName(): string
    {
        return sprintf('%s_%s', $this->indexName, date(format: 'Y-m-d-H-i-s'));
    }

    public function cleanOldIndices(int $numberOfIndicesKept = 1): array
    {
        $indexNames = $this->cluster->getIndexNames();
        $indexNames = array_filter(
            array: $indexNames,
            callback: fn ($indexName) => str_starts_with(haystack: $indexName, needle: self::PREFIX_INDEX)
        );

        $indexNames = array_values(array: $indexNames);

        rsort(array: $indexNames);
        $indicesNamesKept = \array_slice(array: $indexNames, offset: 0, length: $numberOfIndicesKept);
        array_splice(array: $indexNames, offset: 0, length: $numberOfIndicesKept);

        if (0 === \count(value: $indexNames)) {
            return [];
        }

        $indicesNamesDeleted = [];
        foreach ($indexNames as $indexName) {
            $this->client->getIndex(name: $indexName)->delete();
            $indicesNamesDeleted[] = $indexName;
        }

        return [$indicesNamesDeleted, $indicesNamesKept];
    }

    public function getLiveSearchIndexName(): string
    {
        return $this->indexName;
    }

    public function getLiveSearchIndex(): Index
    {
        return $this->client->getIndex(name: $this->getLiveSearchIndexName());
    }

    public function getLiveIndexingIndexName(): string
    {
        return $this->indexName . '_indexing';
    }

    public function getLastIndexRealName(): string
    {
        $indexNames = $this->client->getCluster()->getIndexNames();
        $indexes = [];
        foreach ($indexNames as $indexName) {
            if (!str_starts_with(haystack: $indexName, needle: self::PREFIX_INDEX)) {
                unset($indexNames[$indexName]);

                continue;
            }
            $date = \DateTime::createFromFormat(
                format: 'Y-m-d-H-i-s',
                datetime: str_replace(search: self::PREFIX_INDEX, replace: '', subject: $indexName)
            );

            $indexes[] = [
                'date' => $date,
                'name' => $indexName,
            ];
        }
        // Newest first
        usort(array: $indexes, callback: static fn ($a, $b) => $b['date'] <=> $a['date']);

        return $indexes[0]['name'];
    }

    public function markAsLive(Index $index): Response
    {
        $data = ['actions' => []];

        $data['actions'][] = [
            'remove' => ['index' => '*', 'alias' => $this->getLiveIndexingIndexName()],
        ];
        $data['actions'][] = [
            'remove' => ['index' => '*', 'alias' => $this->getLiveSearchIndexName()],
        ];
        $data['actions'][] = [
            'add' => ['index' => $index->getName(), 'alias' => $this->getLiveIndexingIndexName()],
        ];
        $data['actions'][] = [
            'add' => ['index' => $index->getName(), 'alias' => $this->getLiveSearchIndexName()],
        ];

        return $this->client->request(path: '_aliases', method: Request::POST, data: $data);
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    /**
     * Make the refresh interval higher.
     */
    public function slowDownRefresh(Index $index)
    {
        $index->getSettings()->setRefreshInterval(interval: '60s');
    }

    /**
     * Make the refresh interval normal.
     */
    public function speedUpRefresh(Index $index)
    {
        $index->getSettings()->setRefreshInterval(interval: '1s');
    }
}
