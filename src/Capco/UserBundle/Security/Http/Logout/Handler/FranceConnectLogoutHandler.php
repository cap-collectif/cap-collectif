<?php

namespace Capco\UserBundle\Security\Http\Logout\Handler;

use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwnerInterface;
use HWI\Bundle\OAuthBundle\Security\Core\Authentication\Token\OAuthToken;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FranceConnectLogoutHandler implements LogoutHandlerInterface
{
    public const SESSION_LOGOUT_REQUIRED_KEY = 'franceconnect_logout_required';
    public const SESSION_IMMEDIATE_LOGOUT_REQUIRED_KEY = 'franceconnect_immediate_logout_required';
    public const SESSION_ID_TOKEN_KEY = 'franceconnect_id_token';
    public const SESSION_POST_LOGOUT_REDIRECT_URL_KEY = 'franceconnect_post_logout_redirect_url';
    public const SESSION_AFTER_LOGOUT_REDIRECT_URL_KEY = 'franceconnect_after_logout_redirect_url';

    public function __construct(
        private readonly Manager $toggleManager,
        private readonly ResourceOwnerInterface $resourceOwner,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RouterInterface $router
    ) {}

    public function handle(
        RedirectResponseWithRequestInterface $responseWithRequest
    ): RedirectResponseWithRequestInterface {
        $request = $responseWithRequest->getRequest();
        $token = $this->tokenStorage->getToken();

        if (
            $this->shouldLogoutFromFranceConnect(request: $request, token: $token)
            && $this->toggleManager->isActive(name: 'login_franceconnect')
        ) {
            $logoutURL = $this->getLogoutUrl(
                user: null,
                postLogoutRedirectUrl: null,
                request: $request
            );

            self::clearFranceConnectSession(request: $request);
            $responseWithRequest->setResponse(response: new RedirectResponse(url: $logoutURL));
        }

        return $responseWithRequest;
    }

    public function getLogoutUrl(?User $user = null, ?string $postLogoutRedirectUrl = null, ?Request $request = null): string
    {
        $logoutURL = $this->resourceOwner->getOption(name: 'logout_url');
        $redirectUrl = $postLogoutRedirectUrl ?? $this->router->generate(name: 'app_homepage', parameters: [], referenceType: RouterInterface::ABSOLUTE_URL);
        $idToken = $this->getIdToken(user: $user, request: $request);
        $parameters = [
            'post_logout_redirect_uri' => $redirectUrl,
            'state' => $this->generateNonce(),
        ];
        if ('' !== $idToken) {
            $parameters['id_token_hint'] = $idToken;
        }

        return $logoutURL . '?' . http_build_query(data: $parameters, numeric_prefix: '', arg_separator: '&') ?? '/';
    }

    public static function storeFranceConnectSession(Request $request, string $idToken, ?string $postLogoutRedirectUrl = null): void
    {
        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        $session->set(name: self::SESSION_LOGOUT_REQUIRED_KEY, value: true);
        $session->set(name: self::SESSION_ID_TOKEN_KEY, value: $idToken);
        if (null !== $postLogoutRedirectUrl) {
            $session->set(name: self::SESSION_POST_LOGOUT_REDIRECT_URL_KEY, value: $postLogoutRedirectUrl);
        }
    }

    public static function storeImmediateFranceConnectSession(Request $request, string $idToken, ?string $postLogoutRedirectUrl = null): void
    {
        if (!$request->hasSession()) {
            return;
        }

        self::storeFranceConnectSession(request: $request, idToken: $idToken, postLogoutRedirectUrl: $postLogoutRedirectUrl);
        $request->getSession()->set(name: self::SESSION_IMMEDIATE_LOGOUT_REQUIRED_KEY, value: true);
    }

    public static function storeAfterLogoutRedirectUrl(Request $request, string $redirectUrl): void
    {
        if (!$request->hasSession()) {
            return;
        }

        $request->getSession()->set(name: self::SESSION_AFTER_LOGOUT_REDIRECT_URL_KEY, value: $redirectUrl);
    }

    public static function consumeAfterLogoutRedirectUrl(Request $request): ?string
    {
        if (!$request->hasSession() || (!$request->hasPreviousSession() && !$request->getSession()->isStarted())) {
            return null;
        }

        $session = $request->getSession();
        $redirectUrl = $session->get(name: self::SESSION_AFTER_LOGOUT_REDIRECT_URL_KEY);
        $session->remove(name: self::SESSION_AFTER_LOGOUT_REDIRECT_URL_KEY);

        return \is_string(value: $redirectUrl) && '' !== $redirectUrl ? $redirectUrl : null;
    }

    public static function clearFranceConnectSession(Request $request): void
    {
        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        $session->remove(name: self::SESSION_LOGOUT_REQUIRED_KEY);
        $session->remove(name: self::SESSION_IMMEDIATE_LOGOUT_REQUIRED_KEY);
        $session->remove(name: self::SESSION_ID_TOKEN_KEY);
        $session->remove(name: self::SESSION_POST_LOGOUT_REDIRECT_URL_KEY);
    }

    private function generateNonce(): string
    {
        return md5(string: microtime(as_float: true) . uniqid(prefix: '', more_entropy: true));
    }

    private function shouldLogoutFromFranceConnect(Request $request, mixed $token): bool
    {
        // This check prevents redirecting to FranceConnect logout when the user
        // authenticated only with another workflow (classic auth, Facebook, etc.).
        // We trigger logout only if the current token is a FranceConnect token or if
        // the session explicitly remembers that a FranceConnect session was opened.
        if (
            $request->hasSession()
            && (bool) $request->getSession()->get(name: self::SESSION_LOGOUT_REQUIRED_KEY, default: false)
        ) {
            return true;
        }

        return $token instanceof OAuthToken && 'franceconnect' === $token->getResourceOwnerName();
    }

    private function getIdToken(?User $user = null, ?Request $request = null): string
    {
        if ($user && $user->getFranceConnectIdToken()) {
            return $user->getFranceConnectIdToken();
        }

        $token = $this->tokenStorage->getToken();
        if ($token instanceof OAuthToken) {
            return $token->getRawToken()['id_token'] ?? '';
        }

        if ($request) {
            if ($request->hasSession()) {
                return (string) $request->getSession()->get(name: self::SESSION_ID_TOKEN_KEY, default: '');
            }
        }

        return '';
    }
}
