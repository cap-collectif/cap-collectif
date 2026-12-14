<?php

namespace Capco\UserBundle\Security\Http\Logout\Handler;

use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Repository\AbstractSSOConfigurationRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\OpenID\OpenIDReferrerResolver;
use Doctrine\ORM\EntityManagerInterface;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwnerInterface;
use HWI\Bundle\OAuthBundle\Security\Core\Authentication\Token\OAuthToken;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OpenIDLogoutHandler implements LogoutHandlerInterface
{
    public function __construct(
        private readonly ResourceOwnerInterface $resourceOwner,
        private readonly RouterInterface $router,
        private readonly OpenIDReferrerResolver $refererResolver,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly AbstractSSOConfigurationRepository $repository,
        private readonly EntityManagerInterface $em,
        private readonly string $instanceName
    ) {}

    public function handle(
        RedirectResponseWithRequestInterface $responseWithRequest
    ): RedirectResponseWithRequestInterface {
        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();
        $sessionId = $responseWithRequest
            ->getRequest()
            ->getSession()
            ->getId()
        ;
        if ($token instanceof OAuthToken && 'openid' === $token->getResourceOwnerName()) {
            $oauth2 = $this->repository->findOneByType(type: 'oauth2', isEnabled: true);

            if ($oauth2 instanceof Oauth2SSOConfiguration && $oauth2->isDisconnectSsoOnLogout()) {
                $logoutURL = $this->resourceOwner->getOption(name: 'logout_url');
                $homepageUrl = $this->router->generate(
                    name: 'app_homepage',
                    parameters: [],
                    referenceType: RouterInterface::ABSOLUTE_URL
                );

                if ($responseWithRequest->getRequest()->query->get(key: 'ssoSwitchUser')) {
                    $parameters = [
                        $this->refererResolver->getRefererParameterForLogout() => rtrim(string: $homepageUrl, characters: '/') . '/login/openid?_destination=' . $homepageUrl,
                    ];
                } else {
                    $postLogoutRedirectUri = $oauth2->getPostLogoutRedirectUri() ?: $homepageUrl;
                    $parameters = [
                        $this->refererResolver->getRefererParameterForLogout() => $postLogoutRedirectUri,
                    ];
                    if ($user instanceof User && $sessionId) {
                        $user->removeOpenIdSessionFromUserSession(session: $sessionId);
                        $this->em->flush();
                    }
                }

                $parameters['client_id'] = $oauth2->getClientId();

                $idToken = $token->getRawToken()['id_token'] ?? null;
                if (str_contains(haystack: $this->instanceName, needle: 'occitanie') && $idToken) {
                    $parameters['id_token_hint'] = $idToken;
                }

                $session = $responseWithRequest->getRequest()->getSession();
                $sessionName = $session->getName();
                $session->remove(name: 'theToken');
                $session->invalidate();

                $response = new RedirectResponse(
                    url: $logoutURL . '?' . http_build_query(data: $parameters, numeric_prefix: '', arg_separator: '&') ?? '/'
                );
                $response->headers->clearCookie(name: $sessionName, path: '/');
                $response->headers->clearCookie(name: 'REMEMBERME', path: '/');

                $responseWithRequest->setResponse(response: $response);
            }
        }

        return $responseWithRequest;
    }
}
