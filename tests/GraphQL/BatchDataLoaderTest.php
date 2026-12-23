<?php

namespace Capco\Tests\GraphQL;

use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Overblog\DataLoader\Promise\Adapter\Webonyx\GraphQL\SyncPromiseAdapter;
use Overblog\PromiseAdapter\Adapter\WebonyxGraphQLSyncPromiseAdapter;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Stopwatch\Stopwatch;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks batching, shared cache reuse and invalidation using the real promise and cache adapters.
 */
class BatchDataLoaderTest extends TestCase
{
    public function testBatchesKeysReusesCachedValuesAndInvalidatesAfterAnUpdate(): void
    {
        $adapter = new WebonyxGraphQLSyncPromiseAdapter(webonyxPromiseAdapter: new SyncPromiseAdapter());
        $cache = new TagAwareAdapter(itemsPool: new ArrayAdapter());
        $values = ['first' => 'First title', 'second' => 'Second title'];
        $batches = [];
        $batch = static function (array $keys) use (&$batches, &$values, $adapter) {
            $batches[] = $keys;

            $results = [];
            foreach ($keys as $index => $key) {
                $results[$index] = $values[$key];
            }

            return $adapter->createFulfilled(promiseOrValue: $results);
        };
        $createLoader = static fn () => new class(batchFunction: $batch, promiseFactory: $adapter, logger: new NullLogger(), cache: $cache, cachePrefix: 'test', cacheTtl: 60, debug: true, collector: new GraphQLCollector(), stopwatch: new Stopwatch(), enableCache: true) extends BatchDataLoader {
            protected function serializeKey(mixed $key): string
            {
                return $key;
            }
        };
        $loader = $createLoader();
        $promise = $adapter->createAll(promisesOrValues: [$loader->load(key: 'first'), $loader->load(key: 'second'), $loader->load(key: 'first')]);

        self::assertSame(['First title', 'Second title', 'First title'], $adapter->await(promise: $promise, unwrap: true));
        self::assertSame([['first', 'second']], $batches);

        $nextRequest = $createLoader();
        self::assertSame('First title', $adapter->await(promise: $nextRequest->load(key: 'first'), unwrap: true));
        self::assertCount(1, $batches);

        $values['first'] = 'Updated title';
        $nextRequest->invalidateAll();
        $nextRequest->clearAll();

        self::assertSame('Updated title', $adapter->await(promise: $nextRequest->load(key: 'first'), unwrap: true));
        self::assertSame([['first', 'second'], ['first']], $batches);
    }
}
