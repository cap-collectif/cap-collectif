<?php

namespace Capco\UserBundle\Security;

use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\RedisSessionHandler;
use Symfony\Component\Security\Core\Security;

/**
 * SessionWithJsonHandler adds a JSON string used by NodeJS apps.
 * This allows reading some session data in NodeJS.
 */
class SessionWithJsonHandler extends RedisSessionHandler
{
    final public const SEPARATOR = '___JSON_SESSION_SEPARATOR__';
    private const MICROSECONDS_PER_SECOND = 1_000_000;
    private const RELEASE_LOCK_SCRIPT = <<<'LUA'
        if redis.call("get", KEYS[1]) == ARGV[1] then
            return redis.call("del", KEYS[1])
        end

        return 0
        LUA;

    private int $lockTimeout = 5;
    private readonly string $lockKeyPrefix;
    private readonly \Redis $redis;
    private int $retryDelay = 10000;

    /** @var array<string, string> */
    private array $lockTokens = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        \Redis $redis,
        private readonly Security $security,
        private readonly RequestStack $requestStack,
        string $prefix,
        private readonly LoggerInterface $logger,
        int $sessionLifetime,
        private readonly int $sessionTimeout,
        array $options = []
    ) {
        $options['ttl'] = $sessionLifetime;
        $options['prefix'] = $prefix;
        // /!\ Our session data should be "read-only" :
        // we use parallel requests and want to avoid cascading requests.
        //
        // Unfortunately we are currently using some flash messages that write in the session,
        // so we are stuck until we fix this…
        //
        // TODO https://github.com/cap-collectif/platform/issues/12189

        parent::__construct(redis: $redis, options: $options);
        $this->redis = $redis;
        $this->lockKeyPrefix = $prefix . 'session_lock_';
    }

    public function write($sessionId, $data): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request && str_starts_with(haystack: $request->getPathInfo(), needle: '/_profiler')) {
            $this->logger->info(message: 'Skipping session write for WDT pages.');

            return true;
        }

        $viewer = $this->getUser();

        if (null === $viewer) {
            return parent::write(sessionId: $sessionId, data: $data);
        }

        $this->acquireLock(sessionId: $sessionId);

        try {
            $encodedData = $this->encode(rawPhpSession: $data, viewer: $viewer);

            return parent::write(sessionId: $sessionId, data: $encodedData);
        } finally {
            $this->releaseLock(sessionId: $sessionId);
        }
    }

    public function read($sessionId): string
    {
        $this->acquireLock(sessionId: $sessionId);

        try {
            $encodedSession = parent::read(sessionId: $sessionId);

            // @regex https://regex101.com/r/MCcyPm/1
            $pattern = '/"last_user_activity":(\d+)/';

            if (preg_match(pattern: $pattern, subject: $encodedSession, matches: $matches)) {
                $currentTime = time();

                if ($currentTime - (int) $matches[1] > $this->sessionTimeout) {
                    $this->destroy(sessionId: $sessionId);

                    return '';
                }
            }

            return $this->decode(encodedSession: $encodedSession);
        } finally {
            $this->releaseLock(sessionId: $sessionId);
        }
    }

    public function encode(string $rawPhpSession, ?User $viewer): string
    {
        $encodedSession = $rawPhpSession . self::SEPARATOR;

        if ($viewer) {
            $viewerData = [
                'email' => $viewer->getEmail(),
                'username' => $viewer->getUsername(),
                'id' => GlobalId::toGlobalId(type: 'User', id: $viewer->getId()),
                'isAdmin' => $viewer->isAdmin(),
                'isSuperAdmin' => $viewer->isSuperAdmin(),
                'isShieldAuthorizedUser' => $viewer->isShieldAuthorizedUser(),
                'isProjectAdmin' => $viewer->isProjectAdmin(),
                'isAdminOrganization' => $viewer->isAdminOrganization(),
                'isOrganizationMember' => $viewer->isOrganizationMember(),
                'isMediator' => $viewer->isMediator(),
                'organization' => $viewer->getMemberOfOrganizations()->isEmpty()
                    ? null
                    : GlobalId::toGlobalId(
                        type: 'Organization',
                        id: $viewer->getMemberOfOrganizations()->first()->getOrganization()->getId()
                    ),
            ];

            $encodedSession .= json_encode(value: ['viewer' => $viewerData, 'last_user_activity' => time()], flags: \JSON_THROW_ON_ERROR);
        }

        return $encodedSession;
    }

    /**
     * Decode session data by splitting it from the JSON part.
     */
    public function decode(string $encodedSession): string
    {
        if (empty($encodedSession)) {
            return '';
        }

        $decodedArray = explode(separator: self::SEPARATOR, string: $encodedSession);

        return $decodedArray[0] ?? '';
    }

    public function getRedis(): \Redis
    {
        return $this->redis;
    }

    private function getUser(): ?User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : null;
    }

    /**
     * This function attempts to acquire a lock on a specific session by setting a unique key in Redis.
     * The lock is necessary to prevent multiple processes or requests from concurrently writing to the same session,
     * which could cause race conditions or data inconsistencies.
     *
     * - NX: The key will only be set if it does not already exist. This ensures that the lock is only acquired
     *       if no other process has already taken it.
     * - EX: The lock will automatically expire after a certain period (in seconds). Here, $this->lockTimeout defines
     *       how long the lock remains valid before it is automatically released.
     */
    private function acquireLock(string $sessionId): void
    {
        $lockKey = $this->getLockKey(sessionId: $sessionId);
        $lockToken = bin2hex(string: random_bytes(length: 16));
        $maxRetries = $this->getMaxRetries();

        for ($attempt = 0; $attempt <= $maxRetries; ++$attempt) {
            if ($this->redis->set(key: $lockKey, value: $lockToken, options: ['NX', 'EX' => $this->lockTimeout])) {
                $this->lockTokens[$sessionId] = $lockToken;

                return;
            }

            if ($attempt === $maxRetries) {
                throw new \RuntimeException(message: 'Unable to acquire session lock after multiple retries.');
            }

            usleep(microseconds: $this->retryDelay);
        }
    }

    private function releaseLock(string $sessionId): void
    {
        $lockToken = $this->lockTokens[$sessionId] ?? null;
        if (null === $lockToken) {
            return;
        }

        try {
            $this->redis->eval(script: self::RELEASE_LOCK_SCRIPT, args: [$this->getLockKey(sessionId: $sessionId), $lockToken], num_keys: 1);
        } finally {
            unset($this->lockTokens[$sessionId]);
        }
    }

    private function getLockKey(string $sessionId): string
    {
        return $this->lockKeyPrefix . $sessionId;
    }

    private function getMaxRetries(): int
    {
        return (int) ceil(num: $this->lockTimeout * self::MICROSECONDS_PER_SECOND / $this->retryDelay);
    }
}
