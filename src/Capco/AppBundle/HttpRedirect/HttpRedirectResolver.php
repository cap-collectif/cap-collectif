<?php

namespace Capco\AppBundle\HttpRedirect;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Cache\SameRequestCache;
use Capco\AppBundle\Repository\HttpRedirectRepository;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\Request;

class HttpRedirectResolver
{
    private const MISS_SENTINEL = '__HTTP_REDIRECT_MISS__';
    private const NEGATIVE_CACHE_TTL = 30;

    public function __construct(
        private readonly HttpRedirectRepository $httpRedirectRepository,
        private readonly RedisCache $httpRedirectCache,
        private readonly SameRequestCache $sameRequestCache
    ) {}

    public function resolve(Request $request): ?ResolvedHttpRedirection
    {
        return $this->resolveRequestUri(
            requestUri: (string) ($request->getRequestUri() ?? '/'),
            baseUrl: (string) ($request->getBaseUrl() ?? '')
        );
    }

    public function resolveRequestUri(string $requestUri, string $baseUrl = ''): ?ResolvedHttpRedirection
    {
        $fullPath = $this->normalizeRequestUri(requestUri: $requestUri, baseUrl: $baseUrl);

        $pathWithoutQuery = strtok(string: $fullPath, token: '?') ?: $fullPath;
        $baseKey = $this->buildBaseCacheKey(pathWithoutQuery: $pathWithoutQuery);
        $exactKey = $fullPath !== $pathWithoutQuery ? $this->buildExactCacheKey(fullPath: $fullPath) : null;

        $cacheLookup = $this->resolveFromCache(baseKey: $baseKey, exactKey: $exactKey);
        if ($cacheLookup['hit']) {
            return $cacheLookup['redirect'];
        }

        $redirect = $this->httpRedirectRepository->findMatching(pathWithoutQuery: $pathWithoutQuery, pathWithQuery: $fullPath);

        if (!$redirect) {
            $this->storeMisses(baseKey: $baseKey, exactKey: $exactKey);

            return null;
        }

        $resolvedRedirect = new ResolvedHttpRedirection(
            destinationUrl: $redirect->getDestinationUrl(),
            duration: $redirect->getDuration(),
            redirectType: $redirect->getRedirectType()
        );

        $this->storeResolvedResult(baseKey: $baseKey, exactKey: $exactKey, fullPath: $fullPath, resolvedRedirect: $resolvedRedirect, sourceUrl: $redirect->getSourceUrl());

        return $resolvedRedirect;
    }

    /**
     * @return array{hit: bool, redirect: ?ResolvedHttpRedirection, value?: mixed}
     */
    private function resolveFromCache(string $baseKey, ?string $exactKey): array
    {
        if (null === $exactKey) {
            return $this->lookup(key: $baseKey);
        }

        $exactLookup = $this->lookup(key: $exactKey);
        if (null !== $exactLookup['redirect']) {
            return $exactLookup;
        }

        if ($exactLookup['hit']) {
            $baseLookup = $this->lookup(key: $baseKey);
            if ($baseLookup['hit']) {
                return $baseLookup;
            }

            return $exactLookup;
        }

        return ['hit' => false, 'redirect' => null];
    }

    private function normalizeRequestUri(string $requestUri, string $baseUrl): string
    {
        if ('' === $requestUri) {
            return '/';
        }

        if ('/' !== $requestUri[0]) {
            $requestUri = '/' . $requestUri;
        }

        if ('' === $baseUrl) {
            return $requestUri;
        }

        $pathInfo = substr(string: $requestUri, offset: \strlen(string: $baseUrl));

        if ('' === $pathInfo) {
            return '/';
        }

        return (string) $pathInfo;
    }

    private function buildBaseCacheKey(string $pathWithoutQuery): string
    {
        return 'http_redirect_resolve_base_' . sha1(string: $pathWithoutQuery);
    }

    private function buildExactCacheKey(string $fullPath): string
    {
        return 'http_redirect_resolve_exact_' . sha1(string: $fullPath);
    }

    /**
     * @return array{hit: bool, redirect: ?ResolvedHttpRedirection, value?: mixed}
     */
    private function lookup(string $key): array
    {
        $sameRequestLookup = $this->lookupInCache(cache: $this->sameRequestCache, key: $key);
        if ($sameRequestLookup['hit']) {
            return $sameRequestLookup;
        }

        $redisLookup = $this->lookupInCache(cache: $this->httpRedirectCache, key: $key);
        if ($redisLookup['hit']) {
            $this->storeInCache(cache: $this->sameRequestCache, key: $key, value: $redisLookup['value']);

            return [
                'hit' => true,
                'redirect' => $redisLookup['redirect'],
            ];
        }

        return [
            'hit' => false,
            'redirect' => null,
        ];
    }

    private function storeResolvedRedirect(string $key, ResolvedHttpRedirection $resolvedRedirect): void
    {
        $payload = $resolvedRedirect->toCachePayload();
        $this->storeInCache(cache: $this->sameRequestCache, key: $key, value: $payload);
        $this->storeInCache(cache: $this->httpRedirectCache, key: $key, value: $payload);
    }

    private function storeResolvedResult(
        string $baseKey,
        ?string $exactKey,
        string $fullPath,
        ResolvedHttpRedirection $resolvedRedirect,
        string $sourceUrl
    ): void {
        if (null !== $exactKey && $sourceUrl === $fullPath) {
            $this->storeResolvedRedirect(key: $exactKey, resolvedRedirect: $resolvedRedirect);

            return;
        }

        $this->storeResolvedRedirect(key: $baseKey, resolvedRedirect: $resolvedRedirect);
        if (null !== $exactKey) {
            $this->storeMiss(key: $exactKey);
        }
    }

    private function storeMisses(string $baseKey, ?string $exactKey): void
    {
        $this->storeMiss(key: $baseKey);
        if (null !== $exactKey) {
            $this->storeMiss(key: $exactKey);
        }
    }

    private function storeMiss(string $key): void
    {
        $this->storeInCache(cache: $this->sameRequestCache, key: $key, value: self::MISS_SENTINEL, ttl: self::NEGATIVE_CACHE_TTL);
        $this->storeInCache(cache: $this->httpRedirectCache, key: $key, value: self::MISS_SENTINEL, ttl: self::NEGATIVE_CACHE_TTL);
    }

    /**
     * @return array{hit: bool, redirect: ?ResolvedHttpRedirection, value?: mixed}
     */
    private function lookupInCache(CacheItemPoolInterface $cache, string $key): array
    {
        try {
            $cachedItem = $cache->getItem(key: $key);
            if (!$cachedItem->isHit()) {
                return ['hit' => false, 'redirect' => null];
            }

            $value = $cachedItem->get();
            if (self::MISS_SENTINEL === $value) {
                return ['hit' => true, 'redirect' => null, 'value' => $value];
            }

            if (!\is_array(value: $value)) {
                return ['hit' => false, 'redirect' => null];
            }

            $resolvedRedirect = ResolvedHttpRedirection::fromCachePayload(payload: $value);
            if (!$resolvedRedirect) {
                return ['hit' => false, 'redirect' => null];
            }

            return [
                'hit' => true,
                'redirect' => $resolvedRedirect,
                'value' => $value,
            ];
        } catch (\Throwable) {
            return ['hit' => false, 'redirect' => null];
        }
    }

    private function storeInCache(CacheItemPoolInterface $cache, string $key, mixed $value, ?int $ttl = null): void
    {
        try {
            $cacheItem = $cache->getItem(key: $key);
            $cacheItem->set(value: $value);
            if (null !== $ttl) {
                $cacheItem->expiresAfter(time: $ttl);
            }
            $cache->save(item: $cacheItem);
        } catch (\Throwable) {
            // Fail open: redirect resolution should still work even if cache storage fails.
        }
    }
}
