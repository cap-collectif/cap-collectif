<?php

namespace Capco\AppBundle\GraphQL\DataLoader;

use Capco\AppBundle\DataCollector\GraphQLCollector;
use GraphQL\Executor\Promise\Promise;
use Overblog\DataLoader\DataLoader;
use Overblog\DataLoader\Option;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;
use Symfony\Component\Stopwatch\Stopwatch;

abstract class BatchDataLoader extends DataLoader
{
    private const DATALOADER_PROFILING_EVENT_NAME = 'dataloader_profiling';
    protected string $cacheKey;

    public function __construct(
        callable $batchFunction,
        PromiseAdapterInterface $promiseFactory,
        protected LoggerInterface $logger,
        protected AdapterInterface $cache,
        protected string $cachePrefix,
        protected int $cacheTtl,
        protected bool $debug,
        private readonly GraphQLCollector $collector,
        private readonly Stopwatch $stopwatch,
        protected bool $enableCache
    ) {
        $options = new Option(params: [
            'cacheKeyFn' => function ($key) {
                $serializedKey = $this->serializeKey(key: $key);

                return str_replace(
                    search: ':',
                    replace: '',
                    subject: $this->cachePrefix
                    . '-['
                    . (\is_string(value: $serializedKey)
                        ? $serializedKey
                        : base64_encode(string: var_export(value: $this->serializeKey(key: $key), return: true)))
                    . ']-'
                );
            },
        ]);
        parent::__construct(
            batchLoadFn: function ($ids) use ($batchFunction) {
                $this->collector->addBatchFunction(arguments: $ids, function: $batchFunction);

                return $batchFunction($ids);
            },
            promiseFactory: $promiseFactory,
            options: $options
        );
    }

    public function disableCache(): void
    {
        $this->enableCache = false;
    }

    public function invalidateAll(): void
    {
        if ($this->cache instanceof TagAwareAdapterInterface) {
            $this->cache->invalidateTags(tags: [$this->cachePrefix]);
        }
    }

    /**
     * The load function overrides the base load function from DataLoader and extends it to support caching.
     * Given an array of parameters, it should return a promise that when resolved, return the value from
     * the batch function. If promise is already in cache, create an already fulfilled promise with value
     * from cache to immediatly get it.
     *
     * @param mixed $key An array of parameters (e.g ["proposal" => $proposal, "step" => $step, "includeUnpublished" => false]) or a keyName
     *
     * @return Promise
     *
     * @throws InvalidArgumentException
     *
     * @see DataLoader
     */
    public function load($key)
    {
        $cacheItem = null;
        $result = null;

        if ($this->enableCache) {
            $cacheKey = $this->getCacheKeyFromKey(key: $key);
            $this->collector->incrementCacheRead();
            $cacheItem = $this->cache->getItem(key: $cacheKey);
        }

        if ($this->debug) {
            $this->stopwatch->start(name: self::DATALOADER_PROFILING_EVENT_NAME . $this->cachePrefix);
        }

        if (!$this->enableCache || !$cacheItem->isHit()) {
            if ($this->debug && $this->enableCache) {
                $this->logger->info(
                    message: static::class
                    . ' Cache MISS for: '
                    . var_export(value: $this->serializeKey(key: $key), return: true)
                );
            }
            $promise = parent::load(key: $key);
            if ($promise instanceof Promise) {
                $promise->then(onFulfilled: function ($value) use ($key, &$result, $cacheItem) {
                    $this->prime(key: $key, value: $value);
                    $parts = explode(separator: '\\', string: static::class);
                    $subtype = array_pop(array: $parts);
                    $duration = $this->stopwatch
                        ->stop(name: self::DATALOADER_PROFILING_EVENT_NAME . $this->cachePrefix)
                        ->getDuration()
                    ;

                    if ($this->debug) {
                        $this->collector->addCacheMiss(
                            key: $this->serializeKey(key: $key),
                            subtype: $subtype,
                            duration: $duration,
                            value: $value
                        );
                    }

                    if ($this->enableCache) {
                        $cacheItem
                            ->set(value: $this->normalizeValue(value: $value))
                            ->expiresAfter(time: $this->cacheTtl)
                        ;
                        if ($this->cache instanceof TagAwareAdapterInterface) {
                            $cacheItem->tag(
                                tags: array_merge($this->getCacheTag(key: $key), [$this->cachePrefix])
                            );
                        }
                        $this->cache->save(item: $cacheItem);
                    } else {
                        $result = $value;
                    }

                    if ($this->debug && $this->enableCache) {
                        $this->logger->info(message: 'Saved key into cache with value : ');
                    }
                });
            }

            return $promise;
        }

        if ($this->enableCache) {
            $value = $this->denormalizeValue(value: $cacheItem->get());
            if ($this->debug) {
                $parts = explode(separator: '\\', string: static::class);
                $subtype = array_pop(array: $parts);
                $duration = $this->stopwatch
                    ->stop(name: self::DATALOADER_PROFILING_EVENT_NAME . $this->cachePrefix)
                    ->getDuration()
                ;
                $this->collector->addCacheHit(
                    key: $this->serializeKey(key: $key),
                    subtype: $subtype,
                    duration: $duration,
                    value: $value,
                    cacheKey: $cacheItem->getKey()
                );
            }

            return $this->getPromiseAdapter()->createFulfilled($value);
        }

        return $this->getPromiseAdapter()->createFulfilled($result);
    }

    /**
     * The serializeKey function is used to serialize into the cache the array of parameters.
     *
     * @param mixed $key An array of parameters (e.g ["proposal" => $proposal, "step" => $step, "includeUnpublished" => false]) or a keyName
     *
     * @return array|string
     */
    abstract protected function serializeKey(mixed $key);

    /**
     * The getCacheTag function is used to set tags on cache item.
     *
     * @param mixed $key An array of parameters (e.g ["proposal" => $proposal, "step" => $step, "includeUnpublished" => false]) or a keyName
     */
    protected function getCacheTag(mixed $key): array
    {
        return [];
    }

    protected function normalizeValue($value)
    {
        return $value;
    }

    protected function denormalizeValue($value)
    {
        return $value;
    }
}
