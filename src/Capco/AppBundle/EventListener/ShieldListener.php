<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\RequestParameter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class ShieldListener
{
    final public const AVAILABLE_ROUTES = [
        // Basics
        '_wdt',
        'app_media_file',

        // Login
        'login_check',
        'fos_user_security_logout',
        'facebook_login',
        'openid_login',
        'franceconnect_login',
        'hwi_oauth_service_redirect',
        'saml_login',
        'cas_login',
        'capco_magic_link',

        // Public API
        'graphql_endpoint',

        // API documentation
        'graphiql_endpoint',

        // Internal API and file upload
        // for custom fields at registration
        'graphql_multiple_endpoint',
        'capco_app_api_medias_postmedia',

        // Account confirmation
        'account_confirm_email',
        'account_confirm_new_email',

        // Registration
        'capco_app_api_users_postuser',

        // Invitation
        'capco_app_user_invitation',

        // Password reset
        'capco_user_resetting_request',
        'capco_user_resetting_reset',
        'capco_user_resetting_send_email',
        'capco_user_resetting_check_email',

        // vote by mail
        'capco_app_debate_vote_by_token',
        'app_proposal_vote_cancel',

        // unsubscribe
        'capco_app_action_token',

        // health check
        'health_check',
    ];

    public function __construct(
        protected Manager $manager,
        protected TokenStorageInterface $tokenStorage,
        protected Environment $templating,
        private readonly RoleHierarchyInterface $hierarchy
    ) {}

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (!$this->manager->isActive(name: 'shield_mode')) {
            return;
        }

        // Authenticated users pass the shield only when its optional role restriction allows them.
        $user = $this->tokenStorage->getToken()?->getUser();
        $authenticated = $user instanceof UserInterface;
        if ($authenticated && $this->isAllowed(user: $user)) {
            return;
        }

        $request = $event->getRequest();
        $route = RequestParameter::get(request: $request, key: '_route');

        if (\in_array(needle: $route, haystack: self::AVAILABLE_ROUTES, strict: true)) {
            return;
        }

        if (str_contains(haystack: (string) $route, needle: '_imagine')) {
            return;
        }

        $response = new Response(
            content: $this->templating->render(name: '@CapcoApp/Default/shield.html.twig', context: [
                'locale' => $request->getLocale(),
                'accessDenied' => $authenticated,
            ]),
            status: $authenticated ? Response::HTTP_FORBIDDEN : Response::HTTP_OK
        );
        $event->setResponse(response: $response);
    }

    private function isAllowed(UserInterface $user): bool
    {
        if (!$this->manager->isActive(name: Manager::shield_authorization_controls) || !$this->manager->isActive(name: Manager::shield_authorized_users_only)) {
            return true;
        }

        return \in_array(needle: UserRole::ROLE_SHIELD_AUTHORIZED_USER, haystack: $this->hierarchy->getReachableRoleNames(roles: $user->getRoles()), strict: true);
    }
}
