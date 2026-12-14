<?php

namespace Capco\AppBundle\PublicApi;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Guard\AbstractGuardAuthenticator;

class PublicApiKeyAuthenticator extends AbstractGuardAuthenticator
{
    public function supports(Request $request): bool
    {
        return \in_array(needle: $request->getPathInfo(), haystack: ['/graphql', '/graphql/internal'], strict: true)
            && $request->headers->has(key: 'Authorization');
    }

    public function getCredentials(Request $request)
    {
        $authorizationHeader = $request->headers->get(key: 'Authorization');

        return 0 === stripos(haystack: (string) $authorizationHeader, needle: 'Bearer ') ? substr(string: (string) $authorizationHeader, offset: 7) : $authorizationHeader;
    }

    public function getUser($credentials, UserProviderInterface $userProvider): ?UserInterface
    {
        if (null === $credentials) {
            return null;
        }

        // @phpstan-ignore capcoStyle.namedArguments (User providers use different parameter names.)
        return $userProvider->loadUserByUsername($credentials);
    }

    public function checkCredentials($credentials, UserInterface $user): bool
    {
        return true;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return new Response(content: 'Invalid API Key', status: Response::HTTP_UNAUTHORIZED);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, $providerKey): ?Response
    {
        return null;
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new Response(content: 'Authentication Required', status: Response::HTTP_UNAUTHORIZED);
    }

    public function supportsRememberMe(): bool
    {
        return false;
    }
}
