<?php

namespace Capco\AppBundle\Cache;

use Predis\ClientInterface;
use Symfony\Component\Cache\Adapter\RedisAdapter;

class RedisCache extends RedisAdapter
{
    final public const ONE_MINUTE = 60;
    final public const FIVE_MINUTES = 300;
    final public const ONE_HOUR = 3600;
    final public const ONE_DAY = 50400;

    private readonly ClientInterface $client;

    public function __construct(
        ClientInterface $redisClient,
        private readonly string $namespace = '',
        int $defaultLifetime = 0
    ) {
        parent::__construct(redis: $redisClient, namespace: $namespace, defaultLifetime: $defaultLifetime);
        $this->client = $redisClient;
    }

    public function getItemTtl(string $key): int
    {
        $prefix = '' === $this->namespace ? '' : $this->namespace . static::NS_SEPARATOR;

        return (int) $this->client->ttl($prefix . $key);
    }
}
