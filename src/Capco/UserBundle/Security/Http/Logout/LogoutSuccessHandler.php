<?php

namespace Capco\UserBundle\Security\Http\Logout;

use Capco\AppBundle\Exception\UnserializableException;
use Capco\UserBundle\Security\Http\Logout\Handler\LogoutHandlerInterface;
use Capco\UserBundle\Security\Http\Logout\Handler\RedirectResponseWithRequest;
use Capco\UserBundle\Security\Http\RedirectUrlSanitizer;
use HWI\Bundle\OAuthBundle\Security\Core\Authentication\Token\OAuthToken;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Logout\LogoutSuccessHandlerInterface;

class LogoutSuccessHandler implements LogoutSuccessHandlerInterface
{
    public function __construct(
        /**
         * @var LogoutHandlerInterface[]
         */
        protected array $handlers,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RouterInterface $router,
        private readonly KernelInterface $kernel,
        private readonly RedirectUrlSanitizer $redirectUrlSanitizer
    ) {}

    public function onLogoutSuccess(Request $request): RedirectResponse
    {
        $currentToken = $this->tokenStorage->getToken();
        $theToken = $request->getSession()->get(name: 'theToken');

        $referer = $request->headers->get(key: 'referer') ?? '';
        $isDevAdmin = 'dev' === $this->kernel->getEnvironment() && str_contains(haystack: $referer, needle: 'https://capco.dev/admin-next/');
        $url = $isDevAdmin ? null : $this->redirectUrlSanitizer->sanitize(url: $referer);
        $url ??= $this->router->generate(name: 'app_homepage');

        self::setOauthTokenFromSession(currentToken: $currentToken, theToken: $theToken);
        $responseWithRequest = new RedirectResponseWithRequest(
            request: $request,
            response: new RedirectResponse(url: $url)
        );

        foreach ($this->handlers as $handler) {
            $handler->handle(responseWithRequest: $responseWithRequest);
        }

        return $responseWithRequest->getResponse();
    }

    public static function setOauthTokenFromSession(
        TokenInterface $currentToken,
        ?string $theToken
    ): TokenInterface {
        if (
            $currentToken instanceof OAuthToken
            && '.anon' !== $currentToken->getUser()
            && null === $currentToken->getResourceOwnerName()
            && $theToken
        ) {
            $data = @unserialize(data: $theToken, options: ['allowed_classes' => false]);
            if (!\is_array(value: $data) || !\array_key_exists(key: 1, array: $data) || !\array_key_exists(key: 5, array: $data)) {
                throw new UnserializableException();
            }
            $currentToken->setResourceOwnerName(resourceOwnerName: $data[5]);
            $currentToken->setRawToken(token: $data[1]);
        }

        return $currentToken;
    }
}
