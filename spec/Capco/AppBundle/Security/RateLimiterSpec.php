<?php

namespace spec\Capco\AppBundle\Security;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Security\RateLimiter;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Contracts\Cache\ItemInterface;

class RateLimiterSpec extends ObjectBehavior
{
    public function let(RedisCache $cache, LoggerInterface $logger, KernelInterface $kernel)
    {
        $this->beConstructedWith($cache, $logger, $kernel);
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(RateLimiter::class);
    }

    public function it_should_be_true_on_first_try(RedisCache $cache, ItemInterface $cachedItem)
    {
        $this->prepareMocks(existingCachedValue: null, newCachedValue: 1, cachedItem: $cachedItem, cache: $cache);
        $cachedItem
            ->expiresAfter(time: 60)
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;

        $this->canDoAction('someAction', '123456')->shouldBe(true);
    }

    public function it_should_be_true_up_to_10_tries(RedisCache $cache, ItemInterface $cachedItem)
    {
        $this->prepareMocks(existingCachedValue: 9, newCachedValue: 10, cachedItem: $cachedItem, cache: $cache);
        $cache->getItemTtl(key: RateLimiter::USER_CACHE_KEY . '-someAction-123456')->shouldBeCalled()->willReturn(60);
        $cachedItem
            ->expiresAfter(time: 60)
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;

        $this->canDoAction('someAction', '123456')->shouldBe(true);
    }

    public function it_should_be_false_over_10_tries(RedisCache $cache, ItemInterface $cachedItem)
    {
        $this->prepareMocks(existingCachedValue: 10, newCachedValue: 'RATE_LIMIT_REACHED', cachedItem: $cachedItem, cache: $cache);
        $cache->getItemTtl(key: RateLimiter::USER_CACHE_KEY . '-someAction-123456')->shouldBeCalled()->willReturn(60);
        $cachedItem
            ->expiresAfter(time: 300)
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;

        $this->canDoAction('someAction', '123456')->shouldBe(false);
    }

    public function it_should_be_false_over_N_tries(RedisCache $cache, ItemInterface $cachedItem)
    {
        $specificLimit = 3;
        $this->prepareMocks(existingCachedValue: $specificLimit, newCachedValue: 'RATE_LIMIT_REACHED', cachedItem: $cachedItem, cache: $cache);
        $cache->getItemTtl(key: RateLimiter::USER_CACHE_KEY . '-someAction-123456')->shouldBeCalled()->willReturn(60);
        $cachedItem
            ->expiresAfter(time: 300)
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;

        $this->setLimit($specificLimit);
        $this->canDoAction('someAction', '123456')->shouldBe(false);
    }

    public function it_should_be_true_with_redis_reserved_characters(
        RedisCache $cache,
        ItemInterface $cachedItem,
        LoggerInterface $logger
    ) {
        $this->prepareMocks(existingCachedValue: null, newCachedValue: 1, cachedItem: $cachedItem, cache: $cache);
        $cachedItem
            ->expiresAfter(time: 60)
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;

        $this->canDoAction('someAction', '123:456')->shouldBe(true);
    }

    public function it_should_reset_a_counter_without_expiration(RedisCache $cache, ItemInterface $cachedItem)
    {
        $this->prepareMocks(existingCachedValue: 10, newCachedValue: 1, cachedItem: $cachedItem, cache: $cache);
        $cache->getItemTtl(key: RateLimiter::USER_CACHE_KEY . '-someAction-123456')->shouldBeCalled()->willReturn(-1);
        $cachedItem
            ->expiresAfter(time: 60)
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;

        $this->canDoAction('someAction', '123456')->shouldBe(true);
    }

    public function it_should_reset_a_reached_limit_without_expiration(RedisCache $cache, ItemInterface $cachedItem)
    {
        $this->prepareMocks(existingCachedValue: RateLimiter::LIMIT_REACHED, newCachedValue: 1, cachedItem: $cachedItem, cache: $cache);
        $cache->getItemTtl(key: RateLimiter::USER_CACHE_KEY . '-someAction-123456')->shouldBeCalled()->willReturn(-1);
        $cachedItem
            ->expiresAfter(time: 60)
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;

        $this->canDoAction('someAction', '123456')->shouldBe(true);
    }

    private function prepareMocks(mixed $existingCachedValue, mixed $newCachedValue, mixed $cachedItem, mixed $cache): void
    {
        $cachedItem->get()->willReturn($existingCachedValue);
        $cachedItem->isHit()->willReturn(null !== $existingCachedValue);
        $cachedItem
            ->set($newCachedValue)
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;

        $cache
            ->getItem(RateLimiter::USER_CACHE_KEY . '-someAction-123456')
            ->shouldBeCalled()
            ->willReturn($cachedItem)
        ;
        $cache->save(Argument::type(type: ItemInterface::class))->shouldBeCalled();
    }
}
