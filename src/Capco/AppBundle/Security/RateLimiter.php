<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Cache\RedisCache;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\KernelInterface;

class RateLimiter
{
    final public const USER_CACHE_KEY = 'rateLimiterCacheKey';
    final public const LIMIT_REACHED = 'RATE_LIMIT_REACHED';

    private int $limit = 10;

    public function __construct(
        private readonly RedisCache $cache,
        private readonly LoggerInterface $logger,
        private readonly KernelInterface $kernel,
    ) {}

    public function setLimit(int $limit): self
    {
        $this->limit = $limit;

        return $this;
    }

    /**
     * @param string $identifier For example, $user->getId() or $request->getClientIp()
     */
    public function canDoAction(string $action, string $identifier, int $windowInSeconds = RedisCache::ONE_MINUTE, int $blockDurationInSeconds = 5 * RedisCache::ONE_MINUTE): bool
    {
        $env = $this->kernel->getEnvironment();

        if ('test' === $env) {
            return true;
        }

        // TODO in upgrade of Symfony https://symfony.com/doc/current/rate_limiter.html
        // @var CacheItem $cachedItem
        try {
            $cacheKey = self::USER_CACHE_KEY . '-' . $action . '-' . $identifier;

            // Remove Redis cache reserved characters
            $cacheKey = str_replace(search: ['{', '}', '(', ')', '/', '\\', '@', ':'], replace: '', subject: $cacheKey);

            $cachedItem = $this->cache->getItem(key: $cacheKey);
        } catch (InvalidArgumentException $e) {
            $this->logger->warning(message: 'Rate limiter cache exception: ' . $e->getMessage());

            // In case of problem with cache system, we do not block the underlying functionality.
            return true;
        }
        // first try
        if (!$cachedItem->isHit()) {
            $cachedItem->set(value: 1)->expiresAfter(time: $windowInSeconds);
            $this->cache->save(item: $cachedItem);

            return true;
        }

        try {
            $remainingTtl = $this->cache->getItemTtl(key: $cacheKey);
        } catch (\Throwable $exception) {
            $this->logger->warning(message: 'Rate limiter cache exception: ' . $exception->getMessage());

            return true;
        }

        $valueItem = $cachedItem->get();
        if ($remainingTtl <= 0) {
            $cachedItem->set(value: 1)->expiresAfter(time: $windowInSeconds);
            $this->cache->save(item: $cachedItem);

            return true;
        }
        if (self::LIMIT_REACHED === $valueItem) {
            return false;
        }
        if ($valueItem < $this->limit) {
            $cachedItem->set(value: $valueItem + 1)->expiresAfter(time: $remainingTtl);
            $this->cache->save(item: $cachedItem);

            return true;
        }

        $cachedItem->set(value: self::LIMIT_REACHED)->expiresAfter(time: $blockDurationInSeconds);
        $this->cache->save(item: $cachedItem);

        return false;
    }
}
