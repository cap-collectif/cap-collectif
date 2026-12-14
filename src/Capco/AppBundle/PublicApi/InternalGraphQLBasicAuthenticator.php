<?php

namespace Capco\AppBundle\PublicApi;

use Capco\AppBundle\Client\OnePasswordClient;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\User;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Guard\AbstractGuardAuthenticator;

final class InternalGraphQLBasicAuthenticator extends AbstractGuardAuthenticator
{
    public const ROLE = 'ROLE_INTERNAL_HUB';

    public function __construct(
        private readonly OnePasswordClient $onePasswordClient,
        private readonly string $instanceName
    ) {}

    public function supports(Request $request): bool
    {
        return '/graphql/internal' === $request->getPathInfo()
            && 0 === stripos(haystack: (string) $request->headers->get(key: 'Authorization', default: ''), needle: 'Basic ');
    }

    /**
     * @return array{username: string, password: string}
     */
    public function getCredentials(Request $request): array
    {
        $authorization = (string) $request->headers->get(key: 'Authorization', default: '');
        if (0 !== stripos(haystack: $authorization, needle: 'Basic ')) {
            return ['username' => '', 'password' => ''];
        }

        $decoded = base64_decode(string: substr(string: $authorization, offset: 6), strict: true);
        if (false === $decoded || !str_contains(haystack: $decoded, needle: ':')) {
            return ['username' => '', 'password' => ''];
        }

        [$username, $password] = explode(separator: ':', string: $decoded, limit: 2);

        return ['username' => $username, 'password' => $password];
    }

    public function getUser($credentials, UserProviderInterface $userProvider): ?UserInterface
    {
        if (
            !\is_array(value: $credentials)
            || !\is_string(value: $credentials['username'] ?? null)
            || !\is_string(value: $credentials['password'] ?? null)
            || '' === $credentials['username']
            || '' === $credentials['password']
            || $credentials['username'] !== $this->instanceName
        ) {
            return null;
        }

        try {
            $expectedCredentials = $this->onePasswordClient->credentials(itemName: $this->instanceName);
        } catch (\Throwable $exception) {
            throw new AuthenticationException(message: 'Unable to validate InternalHub credentials.', code: 0, previous: $exception);
        }

        if (!hash_equals(known_string: $expectedCredentials['password'], user_string: $credentials['password'])) {
            return null;
        }

        return new User(username: $this->instanceName, password: null, roles: [self::ROLE]);
    }

    public function checkCredentials($credentials, UserInterface $user): bool
    {
        return true;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return new Response(content: 'Invalid InternalHub credentials', status: Response::HTTP_UNAUTHORIZED, headers: [
            'WWW-Authenticate' => 'Basic realm="graphql-internal"',
        ]);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, mixed $providerKey): ?Response
    {
        return null;
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new Response(content: 'Authentication Required', status: Response::HTTP_UNAUTHORIZED, headers: [
            'WWW-Authenticate' => 'Basic realm="graphql-internal"',
        ]);
    }

    public function supportsRememberMe(): bool
    {
        return false;
    }
}
