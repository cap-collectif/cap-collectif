<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Enum\SSOType;
use Capco\AppBundle\Repository\AbstractSSOConfigurationRepository;
use Capco\AppBundle\Repository\UserInviteRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Handler\UserInvitationHandler;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Psr\Log\LoggerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class UserController extends AbstractController
{
    public function __construct(
        private readonly UserInviteRepository $userInviteRepository,
        private readonly UserRepository $userRepository,
        private readonly AbstractSSOConfigurationRepository $ssoConfigurationRepository,
        private readonly EntityManagerInterface $em,
        private readonly Manager $toggleManager,
        private readonly RouterInterface $router,
        private readonly LoggerInterface $logger,
        private readonly TranslatorInterface $translator
    ) {}

    /**
     * @Route("/invitation", name="capco_app_user_invitation", options={"i18n" = false})
     * @Route("/invitation/", name="capco_app_user_invitation_trailing_slash", options={"i18n" = false})
     *
     * @Template("@CapcoApp/User/invitation.html.twig")
     */
    public function invitation(Request $request)
    {
        $request->getSession()->remove(name: UserInvitationHandler::SESSION_INVITATION_TOKEN);

        try {
            $token = RequestParameter::get(request: $request, key: 'token') ?? '';
            $invitation = $this->getInvitation(token: $token);
            if ($this->accountAlreadyCreated(invitation: $invitation)) {
                return $this->redirectFollowingInvitation(invitation: $invitation);
            }
            $this->checkInvitation(invitation: $invitation);
            $request->getSession()->set(name: UserInvitationHandler::SESSION_INVITATION_TOKEN, value: $token);
        } catch (UserError $error) {
            $this->logger->info(message: $error->getMessage());

            return $this->redirectToHomepage();
        }

        $ssoList = $this->getSSOList();

        return [
            'token' => $token,
            'email' => $invitation->getEmail(),
            'baseUrl' => $this->getInvitationUrl(token: $token),
            'loginFacebook' => $this->isFacebookEnabled(),
            'loginFranceConnect' => $this->isFranceConnectEnabled(),
            'ssoList' => array_values(array: $ssoList),
            'hasEnabledSSO' => $this->hasAnyEnabledSSO(ssoList: $ssoList),
            'isRegistrationAllowed' => $this->toggleManager->isActive(name: 'registration'),
        ];
    }

    private function redirectToHomepage(): RedirectResponse
    {
        return $this->redirectToRoute(route: 'app_homepage');
    }

    private function redirectFollowingInvitation(UserInvite $invitation): RedirectResponse
    {
        if ($invitation->getRedirectionUrl()) {
            return $this->redirect(url: $invitation->getRedirectionUrl());
        }

        return (null === $invitation->getOrganization())
            ? $this->redirectToHomepage()
            : $this->redirect(url: '/admin-next/projects');
    }

    private function getInvitationUrl(string $token): string
    {
        return $this->router->generate(name: 'capco_app_user_invitation', parameters: ['token' => $token]);
    }

    private function getInvitation(string $token): UserInvite
    {
        $invitation = $this->userInviteRepository->findOneByToken(token: $token);
        if ($invitation) {
            return $invitation;
        }

        $this->logger->error(message: "Invitation matching token : {$token} not found.");
        $this->addFlash(type: 'danger', message: $this->translator->trans(id: 'invalid-token', parameters: [], domain: 'CapcoAppBundle'));

        throw new UserError(message: 'invitation not found : ' . $token);
    }

    private function checkInvitation(UserInvite $invitation): void
    {
        if ($invitation->hasExpired()) {
            $this->addFlash(type: 'danger', message: 'user-invitation-expired');
            $this->em->remove($invitation);
            $this->em->flush();

            throw new UserError(message: 'invitation expired for token : ' . $invitation->getToken());
        }
    }

    private function accountAlreadyCreated(UserInvite $invitation): bool
    {
        return null !== $this->userRepository->findOneByEmail(email: $invitation->getEmail());
    }

    /**
     * @return array<int<0, max>, array{type: string, name: string}>
     */
    private function getSSOList(): array
    {
        $ssoList = $this->ssoConfigurationRepository->findBy(criteria: ['enabled' => true]);
        $transform = function ($sso) {
            if ($sso instanceof Oauth2SSOConfiguration) {
                return [
                    'type' => 'oauth2',
                    'name' => $sso->getName(),
                ];
            }
            if ($sso instanceof CASSSOConfiguration && $this->isCASEnabled()) {
                return [
                    'type' => 'cas',
                    'name' => $sso->getName(),
                ];
            }

            return null;
        };

        $mappedSsoList = [];

        foreach ($ssoList as $key => $sso2) {
            $mappedSsoList[$key] = $transform(sso: $sso2);
        }

        $ssoList = array_values(
            array: $mappedSsoList
        );
        $ssoList = array_filter(array: $ssoList, callback: fn ($sso) => null !== $sso);
        if ($this->isSAMLEnabled()) {
            $ssoList[] = ['type' => 'saml', 'name' => 'Saml'];
        }

        return $ssoList;
    }

    private function hasAnyEnabledSSO(array $ssoList): bool
    {
        return $this->isFacebookEnabled()
            || $this->isFranceConnectEnabled()
            || \count(value: $ssoList) > 0;
    }

    private function isFacebookEnabled(): bool
    {
        return null !== $this->ssoConfigurationRepository->findOneByType(type: SSOType::FACEBOOK, isEnabled: true);
    }

    private function isFranceConnectEnabled(): bool
    {
        return $this->toggleManager->isActive(name: 'login_franceconnect')
            && $this->ssoConfigurationRepository->findOneByType(type: SSOType::FRANCE_CONNECT, isEnabled: true);
    }

    private function isSAMLEnabled(): bool
    {
        return $this->toggleManager->isActive(name: 'login_saml');
    }

    private function isCASEnabled(): bool
    {
        return $this->toggleManager->isActive(name: 'login_cas');
    }
}
