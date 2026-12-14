<?php

declare(strict_types=1);

namespace Capco\UserBundle\Authenticator;

use Capco\AppBundle\FileSystem\ConfigFileSystem;
use Capco\UserBundle\Authenticator\Dto\MagicLinkPayload;
use Capco\UserBundle\Authenticator\Exception\InvalidTokenException;
use Capco\UserBundle\Security\Core\User\UserEmailProvider;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\UserInterface;

class MagicLinkAuthenticator
{
    final public const JWT_ENCRYPTION_ALGORITHM = 'RS256';
    final public const TOKEN_CONFIG_FOLDER = '/jwt';
    final public const DEFAULT_TOKEN_LIFETIME_IN_MINUTES = 5;

    private ?string $redirectUrl = null;

    public function __construct(
        private readonly UserEmailProvider $userProvider,
        private readonly ConfigFileSystem $filesystem,
        private readonly string $firewallName,
        private readonly int $tokenLifetimeInMinutes = self::DEFAULT_TOKEN_LIFETIME_IN_MINUTES
    ) {}

    /**
     * @throws InvalidTokenException
     */
    public function authenticateToken(string $token): UsernamePasswordToken
    {
        $payload = $this->deserializePayload(token: $token);
        $user = $this->authenticateUser(payload: $payload);
        $this->redirectUrl = $this->sanitizeUrl(url: $payload->getRedirect());

        $rolesAsString = [];

        foreach ($user->getRoles() as $key => $role) {
            $rolesAsString[$key] = \is_string(value: $role) ? $role : $role->getRole();
        }

        return new UsernamePasswordToken($user, $user->getPassword(), $this->firewallName, $rolesAsString);
    }

    public function getRedirectUrl(): ?string
    {
        return $this->redirectUrl;
    }

    private function deserializePayload(string $token): MagicLinkPayload
    {
        $publicKey = $this->filesystem->get(key: self::TOKEN_CONFIG_FOLDER . '/public.pem')->getContent();

        $payload = JWT::decode(jwt: $token, keyOrKeyArray: new Key(keyMaterial: $publicKey, algorithm: self::JWT_ENCRYPTION_ALGORITHM));

        return MagicLinkPayload::createFromPayload(payload: $payload);
    }

    private function authenticateUser(MagicLinkPayload $payload): UserInterface
    {
        $user = $this->userProvider->findUser(email: $payload->getEmail());

        if ($this->isOutOfDate(payload: $payload)) {
            throw new InvalidTokenException(message: 'Token is out of date');
        }

        if (!$user) {
            throw new InvalidTokenException(message: 'User not found');
        }

        return $user;
    }

    private function isOutOfDate(MagicLinkPayload $payload): bool
    {
        $expirationDate = $payload->getCreatedAt()->modify("+{$this->tokenLifetimeInMinutes} minutes");
        $now = new \DateTime();

        return $now > $expirationDate;
    }

    private function sanitizeUrl(string $url): ?string
    {
        $url = preg_replace(pattern: '/<script\b[^>]*>(.*?)<\/script>/is', replacement: '', subject: $url);

        return false !== filter_var(value: $url, filter: \FILTER_SANITIZE_URL) ? $url : null;
    }
}
