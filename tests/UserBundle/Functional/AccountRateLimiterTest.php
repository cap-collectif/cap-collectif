<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Exception\RecentlySentException;
use Capco\AppBundle\Security\RateLimiter;
use Capco\AppBundle\Service\EmailRateLimiter;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises public limiter rules with isolated in-memory doubles and one real Redis expiration contract.
 */
final class AccountRateLimiterTest extends KernelTestCase
{
    public function testActionLimitIsIsolatedByActionAndIdentity(): void
    {
        $limiter = new RateLimiter(cache: $this->cache(), logger: new NullLogger(), kernel: $this->kernel(environment: 'prod'));
        $limiter->setLimit(limit: 3);
        for ($attempt = 0; $attempt < 3; ++$attempt) {
            self::assertTrue($limiter->canDoAction(action: 'register', identifier: 'identity-one'));
        }
        self::assertFalse($limiter->canDoAction(action: 'register', identifier: 'identity-one'));
        self::assertFalse($limiter->canDoAction(action: 'register', identifier: 'identity-one'));
        self::assertTrue($limiter->canDoAction(action: 'register', identifier: 'identity-two'));
        self::assertTrue($limiter->canDoAction(action: 'email-change', identifier: 'identity-one'));
    }

    public function testEmailLimitBlocksImmediateRepeatButAllowsOtherAddress(): void
    {
        $limiter = new EmailRateLimiter(redis: $this->cache(), logger: new NullLogger(), kernel: $this->kernel(environment: 'prod'));
        $limiter->rateLimit(cacheKey: 'first-email');
        $limiter->rateLimit(cacheKey: 'second-email');
        $this->expectException(RecentlySentException::class);
        $limiter->rateLimit(cacheKey: 'first-email');
    }

    public function testExpiredEmailLimitAllowsAnotherRequest(): void
    {
        $cache = $this->cache();
        $limiter = new EmailRateLimiter(redis: $cache, logger: new NullLogger(), kernel: $this->kernel(environment: 'prod'));
        // Expire a limit created through the public API, without waiting on a clock.
        $limiter->rateLimit(cacheKey: 'expired-email', expiresAfterInSeconds: -1);
        $limiter->rateLimit(cacheKey: 'expired-email');
        $this->expectException(RecentlySentException::class);
        $limiter->rateLimit(cacheKey: 'expired-email');
    }

    public function testTestEnvironmentDeliberatelyBypassesBothLimiters(): void
    {
        $cache = $this->cache();
        $kernel = $this->kernel(environment: 'test');
        $limiter = new RateLimiter(cache: $cache, logger: new NullLogger(), kernel: $kernel);
        $limiter->setLimit(limit: 1);
        self::assertTrue($limiter->canDoAction(action: 'register', identifier: 'identity'));
        self::assertTrue($limiter->canDoAction(action: 'register', identifier: 'identity'));
        $emailLimiter = new EmailRateLimiter(redis: $cache, logger: new NullLogger(), kernel: $kernel);
        $emailLimiter->rateLimit(cacheKey: 'email');
        $emailLimiter->rateLimit(cacheKey: 'email');
    }

    public function testRedisExpirationIsPreservedWhenIncrementing(): void
    {
        self::bootKernel();
        $cache = self::getContainer()->get(id: RedisCache::class);
        self::assertInstanceOf(RedisCache::class, $cache);
        $suffix = bin2hex(string: random_bytes(length: 8));
        $action = 'rate-limiter-test-' . $suffix;
        $identifier = 'identity-' . $suffix;
        $cacheKey = RateLimiter::USER_CACHE_KEY . '-' . $action . '-' . $identifier;
        $limiter = new RateLimiter(cache: $cache, logger: new NullLogger(), kernel: $this->kernel(environment: 'prod'));
        $limiter->setLimit(limit: 3);

        try {
            self::assertTrue($limiter->canDoAction(action: $action, identifier: $identifier, windowInSeconds: 60));
            self::assertGreaterThan(0, $cache->getItemTtl(key: $cacheKey));

            self::assertTrue($limiter->canDoAction(action: $action, identifier: $identifier, windowInSeconds: 60));
            self::assertGreaterThan(0, $cache->getItemTtl(key: $cacheKey));
        } finally {
            $cache->deleteItem(key: $cacheKey);
            self::ensureKernelShutdown();
        }
    }

    private function cache(): RedisCache
    {
        $pool = new ArrayAdapter();
        $cache = $this->createStub(RedisCache::class);
        $cache->method('getItem')->willReturnCallback($pool->getItem(...));
        $cache->method('save')->willReturnCallback($pool->save(...));
        $cache->method('getItemTtl')->willReturn(900);

        return $cache;
    }

    private function kernel(string $environment): KernelInterface
    {
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn($environment);

        return $kernel;
    }
}
