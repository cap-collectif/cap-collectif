<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Repository\AbstractSSOConfigurationRepository;
use Capco\AppBundle\Repository\FranceConnectSSOConfigurationRepository;
use Capco\AppBundle\Repository\Oauth2SSOConfigurationRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\Capco\UserBundle\OpenID\ReferrerResolver\KeycloakReferrerResolver;
use Capco\UserBundle\OpenID\OpenIDReferrerResolver;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class SSOController extends Controller
{
    public function __construct(
        protected Manager $toggleManager,
        protected AbstractSSOConfigurationRepository $ssoRepository,
        protected OpenIDReferrerResolver $referrerResolver,
        protected FranceConnectSSOConfigurationRepository $fcRepository,
        protected Oauth2SSOConfigurationRepository $authRepository
    ) {}

    /**
     * @Route("/sso/switch-user", name="app_sso_switch_user", options={"i18n" = false})
     *
     * @Template("@CapcoApp/Default/sso_switch_user.html.twig")
     */
    public function switchUserAction()
    {
        $user = $this->getUser();

        if (!$user || !$this->toggleManager->isActive(name: 'oauth2_switch_user')) {
            return $this->redirect(url: '/');
        }

        return [];
    }

    /**
     * @Route("/sso/profile", name="app_sso_profile", options={"i18n" = false})
     */
    public function profileAction(Request $request): RedirectResponse
    {
        $user = $this->getUser();

        if (!$user || $this->toggleManager->isActive(name: 'profiles')) {
            return $this->redirect(url: '/');
        }

        $ssoConfiguration = null;

        if ($user->isFranceConnectAccount()) {
            $ssoConfiguration = $this->fcRepository->findOneBy(criteria: ['enabled' => 1]);
        } elseif ($user->isOpenidAccount()) {
            $ssoConfiguration = $this->authRepository->findOneBy(criteria: ['enabled' => 1]);
        } else {
            $ssoConfiguration = $this->ssoRepository->findOneBy(criteria: ['enabled' => 1]);
        }

        if (!$ssoConfiguration || !$ssoConfiguration->getProfileUrl()) {
            return $this->redirect(url: '/');
        }

        $referrer = $request->query->get(key: 'referrer', default: $request->getBaseUrl());
        $parameters = [
            $this->referrerResolver->getRefererParameterForProfile() => $referrer,
        ];

        if (
            $ssoConfiguration instanceof Oauth2SSOConfiguration
            && $this->referrerResolver->getRefererResolver() instanceof KeycloakReferrerResolver
        ) {
            $parameters = [
                'referrer' => $ssoConfiguration->getClientId(),
                'referrer_uri' => $referrer,
            ];
        }

        return $this->redirect(
            url: sprintf(
                '%s?%s',
                $ssoConfiguration->getProfileUrl(),
                http_build_query(data: $parameters)
            )
        );
    }
}
