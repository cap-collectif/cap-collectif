<?php

namespace Capco\AppBundle\Utils;

use EmailChecker\Adapter\AdapterInterface;
use EmailChecker\Utilities;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Symfony\Contracts\Cache\CacheInterface;

final class DisposableEmailDomainAdapter implements AdapterInterface, CacheWarmerInterface
{
    /** @var null|array<string, true> */
    private ?array $domains = null;

    public function __construct(
        private readonly string $filename,
        private readonly CacheInterface $cache
    ) {}

    public function isThrowawayDomain($domain): bool
    {
        return isset($this->getDomains()[$domain]);
    }

    public function isOptional(): bool
    {
        return false;
    }

    public function warmUp(string $cacheDir): array
    {
        $this->getDomains();

        return [];
    }

    /** @return array<string, true> */
    private function getDomains(): array
    {
        if (null !== $this->domains) {
            return $this->domains;
        }

        $file = @stat(filename: $this->filename);
        if (false === $file) {
            throw new \InvalidArgumentException(message: \sprintf('File "%s" not found.', $this->filename));
        }

        $key = \sprintf('domains.%d.%d.%d.%d', $file['ino'], $file['ctime'], $file['mtime'], $file['size']);

        /** @var array<string, true> $domains */
        $domains = $this->cache->get(key: $key, callback: function (): array {
            $contents = file_get_contents(filename: $this->filename);
            if (false === $contents) {
                throw new \RuntimeException(message: \sprintf('Unable to read disposable email domains from "%s".', $this->filename));
            }

            return array_fill_keys(keys: Utilities::parseLines(content: $contents), value: true);
        });

        return $this->domains = $domains;
    }
}
