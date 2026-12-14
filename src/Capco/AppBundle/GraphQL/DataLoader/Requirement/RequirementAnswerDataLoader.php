<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Requirement;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Doctrine\DBAL\Connection;
use GraphQL\Executor\Promise\Promise;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

/** @phpstan-type AnswerKey array{'user'|'participant', string, string} */
final class RequirementAnswerDataLoader extends BatchDataLoader
{
    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        private readonly Connection $connection,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch
    ) {
        parent::__construct(batchFunction: $this->all(...), promiseFactory: $promiseFactory, logger: $logger, cache: $cache, cachePrefix: $cachePrefix, cacheTtl: $cacheTtl, debug: $debug, collector: $collector, stopwatch: $stopwatch, enableCache: false);
    }

    /** @param list<AnswerKey> $keys */
    public function all(array $keys): Promise
    {
        $contributors = $requirements = $answers = [];
        foreach ($keys as [$kind, $contributorId, $requirementId]) {
            $contributors[$kind][$contributorId] = true;
            $requirements[$kind][$requirementId] = true;
        }

        foreach (['user' => 'user_id', 'participant' => 'participant_id'] as $kind => $column) {
            if (!isset($contributors[$kind])) {
                continue;
            }

            $table = $kind . '_requirement';
            $rows = $this->connection->fetchAllAssociative(
                query: "SELECT {$column} AS contributor_id, requirement_id FROM {$table} WHERE {$column} IN (?) AND requirement_id IN (?)",
                params: [array_keys(array: $contributors[$kind]), array_keys(array: $requirements[$kind])],
                types: [Connection::PARAM_STR_ARRAY, Connection::PARAM_STR_ARRAY]
            );
            foreach ($rows as $row) {
                $answers[$kind][$row['contributor_id']][$row['requirement_id']] = true;
            }
        }

        $transform = static fn (array $key): bool => isset($answers[$key[0]][$key[1]][$key[2]]);

        $mappedKeys = [];

        foreach ($keys as $index => $key) {
            $mappedKeys[$index] = $transform(key: $key);
        }

        return $this->getPromiseAdapter()->createAll($mappedKeys);
    }

    /** @return AnswerKey */
    protected function serializeKey(mixed $key): array
    {
        return $key;
    }
}
