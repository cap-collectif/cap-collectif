<?php

namespace Capco\UserBundle\Controller;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\UserNotificationsConfiguration;
use Capco\AppBundle\GraphQL\Mutation\DeleteAccountMutation;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Repository\CommentRepository;
use Capco\AppBundle\Repository\EventRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\AppBundle\Repository\Organization\OrganizationRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\AppBundle\Repository\SourceRepository;
use Capco\AppBundle\Repository\UserArchiveRepository;
use Capco\AppBundle\Repository\UserNotificationsConfigurationRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\Http\Logout\Handler\FranceConnectLogoutHandler;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @Route("/profile")
 */
class ProfileController extends Controller
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly UserRepository $userRepository,
        private readonly ArgumentRepository $argumentRepository,
        private readonly SourceRepository $sourceRepository,
        private readonly ReplyRepository $replyRepository,
        private readonly EventRepository $eventRepository,
        private readonly ProjectRepository $projectRepository,
        private readonly CommentRepository $commentRepository,
        private readonly OpinionVersionRepository $opinionVersionRepository,
        private readonly UserNotificationsConfigurationRepository $userNotificationsConfigurationRepository,
        private readonly UserArchiveRepository $userArchiveRepository,
        private readonly TranslatorInterface $translator,
        private readonly EntityManagerInterface $em,
        private readonly DeleteAccountMutation $deleteAccountMutation,
        private readonly FranceConnectLogoutHandler $franceConnectLogoutHandler,
        private readonly RouterInterface $router,
        private readonly OrganizationRepository $organizationRepository,
        private readonly string $firewallName,
        private readonly string $projectDir
    ) {}

    /**
     * @Route("/edit-profile", name="capco_profile_edit")
     *
     * @Template("@CapcoUser/Profile/edit_profile.html.twig")
     *
     * @Security("is_granted('ROLE_USER')")
     */
    public function editProfileAction()
    {
        return [];
    }

    /**
     * @Route("/franceconnect/associate", name="capco_profile_franceconnect_associate", options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_USER')")
     */
    public function franceConnectAssociateAction(Request $request): RedirectResponse
    {
        FranceConnectLogoutHandler::clearFranceConnectSession(request: $request);
        if ($request->hasSession()) {
            $request->getSession()->remove(name: FranceConnectLogoutHandler::SESSION_AFTER_LOGOUT_REDIRECT_URL_KEY);
        }

        $callbackUrl = $this->router->generate(
            name: 'capco_profile_franceconnect_association_return',
            parameters: [],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );

        return $this->redirect(
            url: $this->router->generate(
                name: 'hwi_oauth_service_redirect',
                parameters: [
                    'service' => 'franceconnect',
                    '_destination' => $callbackUrl,
                ],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            )
        );
    }

    /**
     * @Route("/franceconnect/association-return", name="capco_profile_franceconnect_association_return", options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_USER')")
     */
    public function franceConnectAssociationReturnAction(Request $request): RedirectResponse
    {
        $profileUrl = $this->router->generate(name: 'capco_profile_edit', parameters: [], referenceType: UrlGeneratorInterface::ABSOLUTE_URL) . '#account';

        if (
            $request->hasSession()
            && (bool) $request->getSession()->get(name: FranceConnectLogoutHandler::SESSION_IMMEDIATE_LOGOUT_REQUIRED_KEY, default: false)
        ) {
            FranceConnectLogoutHandler::storeAfterLogoutRedirectUrl(request: $request, redirectUrl: $profileUrl);
            $logoutUrl = $this->franceConnectLogoutHandler->getLogoutUrl(user: null, postLogoutRedirectUrl: null, request: $request);
            FranceConnectLogoutHandler::clearFranceConnectSession(request: $request);

            return $this->redirect(url: $logoutUrl);
        }

        return $this->redirect(url: $profileUrl);
    }

    /**
     * @Route("/followings/{token}", name="capco_profile_followings_login")
     */
    public function loginAndShowEditFollowingsAction(Request $request, string $token)
    {
        $userNotificationsConfiguration = $this->userNotificationsConfigurationRepository->findOneBy(
            criteria: ['unsubscribeToken' => $token]
        );
        if (!$userNotificationsConfiguration) {
            throw new NotFoundHttpException();
        }
        if (!$this->getUser()) {
            $this->loginWithToken(request: $request, userNotificationsConfiguration: $userNotificationsConfiguration);
        }

        return $this->redirectToRoute(route: 'capco_profile_edit', parameters: ['_fragment' => 'followings']);
    }

    /**
     * @Route("/download_archive", name="capco_profile_download_archive", options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_USER')")
     */
    public function downloadArchiveAction(Request $request)
    {
        $archive = $this->userArchiveRepository->getLastForUser(user: $this->getUser());

        if (!$archive) {
            throw new NotFoundHttpException(message: 'Archive not found');
        }

        $file = $this->projectDir . '/public/export/' . $archive->getPath();

        if (!file_exists(filename: $file)) {
            throw new NotFoundHttpException(message: 'Export not found');
        }

        return (new BinaryFileResponse(file: $file))->setContentDisposition(
            disposition: ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            filename: 'export.zip'
        );
    }

    /**
     * @Route("/download_archive/{token}", name="capco_profile_data_login", options={"i18n" = false})
     */
    public function loginAndShowDataAction(Request $request, string $token)
    {
        $userNotificationsConfiguration = $this->userNotificationsConfigurationRepository->findOneBy(
            criteria: ['unsubscribeToken' => $token]
        );
        if (!$userNotificationsConfiguration) {
            throw new NotFoundHttpException();
        }
        if (!$this->getUser()) {
            $this->loginWithToken(request: $request, userNotificationsConfiguration: $userNotificationsConfiguration);
        }

        return $this->redirectToRoute(route: 'capco_profile_edit', parameters: ['#' => 'export']);
    }

    /**
     * @Route("/notifications/{token}", name="capco_profile_notifications_login", options={"i18n" = false})
     */
    public function loginAndShowNotificationsOptionsAction(Request $request, string $token)
    {
        $userNotificationsConfiguration = $this->userNotificationsConfigurationRepository->findOneBy(
            criteria: ['unsubscribeToken' => $token]
        );
        if (!$userNotificationsConfiguration) {
            throw new NotFoundHttpException();
        }
        if (!$this->getUser()) {
            $this->loginWithToken(request: $request, userNotificationsConfiguration: $userNotificationsConfiguration);
        }

        return $this->redirectToRoute(route: 'capco_profile_edit', parameters: ['#' => 'notifications']);
    }

    /**
     * @Route("/notifications/disable/{token}", name="capco_profile_notifications_disable", options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_USER')")
     */
    public function disableNotificationsAction(Request $request, string $token)
    {
        /** @var UserNotificationsConfiguration $userNotificationsConfiguration */
        $userNotificationsConfiguration = $this->userNotificationsConfigurationRepository->findOneBy(
            criteria: ['unsubscribeToken' => $token]
        );
        if (!$userNotificationsConfiguration) {
            throw new NotFoundHttpException();
        }
        if (!$this->getUser()) {
            $this->loginWithToken(request: $request, userNotificationsConfiguration: $userNotificationsConfiguration);
        }
        $userNotificationsConfiguration->disableAllNotifications();
        $this->em->flush($userNotificationsConfiguration);
        $this->addFlash(
            type: 'sonata_flash_success',
            message: $this->translator->trans(id: 'resetting.notifications.flash.success', parameters: [], domain: 'CapcoAppBundle')
        );

        return $this->redirectToRoute(route: 'capco_profile_edit', parameters: ['#' => 'notifications']);
    }

    /**
     * @Route("/", name="capco_user_profile_show", defaults={"_feature_flags" = "profiles"})
     * @Route("/{slug}", name="capco_user_profile_show_all", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/show.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showAction(?string $slug = null)
    {
        if (
            !$slug
            && !$this->get(id: 'security.authorization_checker')->isGranted('IS_AUTHENTICATED_FULLY')
        ) {
            throw $this->createAccessDeniedException();
        }

        $user = $slug ? $this->userRepository->findOneBySlug($slug) : $this->getUser();

        if (!$user instanceof User) {
            throw $this->createNotFoundException();
        }

        $arguments = $this->argumentRepository->getByUser(user: $user);
        $replies = $this->replyRepository->getByAuthor(author: $user);
        $sources = $this->sourceRepository->getByUser(user: $user);
        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'eventsCount' => $eventsCount,
            'arguments' => $arguments,
            'replies' => $replies,
            'sources' => $sources,
            'argumentsLabels' => Argument::$argumentTypesLabels,
        ];
    }

    /**
     * @Route("/organization", name="capco_organization_profile_show", options={"i18n" = false})
     * @Route("/organization/{slug}", name="capco_organization_profile_show_all", options={"i18n" = false})
     *
     * @Template("@CapcoUser/Organization/show.html.twig")
     */
    public function showOrganizationAction(?string $slug = null)
    {
        if (
            !$slug
            && !$this->get(id: 'security.authorization_checker')->isGranted('IS_AUTHENTICATED_FULLY')
        ) {
            throw $this->createAccessDeniedException();
        }

        $organization = $slug ? $this->organizationRepository->findOneBySlug(slug: $slug) : null;

        if (!$organization instanceof Organization) {
            throw $this->createNotFoundException();
        }

        // Organization profile pages are rendered by Next.js. Symfony keeps
        // the route to preserve URL generation before handing off.
        return new Response(content: '', status: Response::HTTP_I_AM_A_TEAPOT);
    }

    /**
     * @Route("/{slug}/projects", name="capco_user_profile_show_projects", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserProjects.html.twig")
     */
    public function showProjectsAction(User $user)
    {
        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/{slug}/opinions", name="capco_user_profile_show_opinions", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserOpinions.html.twig")
     *
     * @return array
     */
    public function showOpinionsAction(User $user)
    {
        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/{slug}/versions", name="capco_user_profile_show_opinions_versions", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserOpinionVersions.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showOpinionVersionsAction(User $user)
    {
        $versions = $this->opinionVersionRepository->getByUser(user: $user, viewer: $this->getUser());

        return ['user' => $user, 'versions' => $versions];
    }

    /**
     * @Route("/{slug}/proposals", name="capco_user_profile_show_proposals", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserProposals.html.twig")
     */
    public function showProposalsAction(User $user)
    {
        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/{slug}/replies", name="capco_user_profile_show_replies", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserReplies.html.twig")
     */
    public function showRepliesAction(User $user)
    {
        $replies = $this->replyRepository->getByAuthor(author: $user);
        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'replies' => $replies,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/{slug}/arguments", name="capco_user_profile_show_arguments", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserArguments.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showArgumentsAction(User $user)
    {
        $arguments = $this->argumentRepository->getByUser(user: $user);

        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'arguments' => $arguments,
            'argumentsLabels' => Argument::$argumentTypesLabels,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/{slug}/sources", name="capco_user_profile_show_sources", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserSources.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showSourcesAction(User $user)
    {
        $sources = $this->sourceRepository->getByUser(user: $user);

        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'sources' => $sources,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/{slug}/comments", name="capco_user_profile_show_comments", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserComments.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showCommentsAction(User $user)
    {
        $comments = $this->commentRepository->getByUser(user: $user);

        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'comments' => $comments,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/{slug}/votes", name="capco_user_profile_show_votes", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserVotes.html.twig")
     */
    public function showVotesAction(User $user)
    {
        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/{slug}/events", name="capco_user_profile_show_events", defaults={"_feature_flags" = "profiles"})
     *
     * @Template("@CapcoUser/Profile/showUserEvents.html.twig")
     */
    public function showEventsAction(User $user)
    {
        $eventsCount = $this->getEventsCount(user: $user);

        return [
            'user' => $user,
            'eventsCount' => $eventsCount,
        ];
    }

    /**
     * @Route("/delete-account/csrf-token", name="get_csrf_token", options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_USER')")
     */
    public function getCsrfToken(CsrfTokenManagerInterface $csrfTokenManager): JsonResponse
    {
        $token = $csrfTokenManager->getToken(tokenId: 'delete_account')->getValue();

        return new JsonResponse(data: ['csrfToken' => $token]);
    }

    /**
     * @Route("/deleteAccount/{type}", name="capco_profile_delete_account", methods={"POST"}, options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_USER')")
     */
    public function deleteAccount(string $type, Request $request, CsrfTokenManagerInterface $csrfTokenManager): RedirectResponse
    {
        $csrfToken = $request->request->get(key: 'csrfToken');

        if (!\is_string(value: $csrfToken) || '' === $csrfToken || !$csrfTokenManager->isTokenValid(token: new CsrfToken(id: 'delete_account', value: $csrfToken))) {
            throw new AccessDeniedException(message: 'Invalid CSRF token');
        }

        $redirectUrl = $this->router->generate(
            name: 'app_homepage',
            parameters: ['deleteType' => $type],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );

        $user = $this->getUser();
        if (
            $user->getFranceConnectIdToken()
            || (
                $request->hasSession()
                && (bool) $request->getSession()->get(name: FranceConnectLogoutHandler::SESSION_LOGOUT_REQUIRED_KEY, default: false)
            )
        ) {
            FranceConnectLogoutHandler::storeAfterLogoutRedirectUrl(request: $request, redirectUrl: $redirectUrl);
            $redirectUrl = $this->franceConnectLogoutHandler->getLogoutUrl(user: $user, postLogoutRedirectUrl: null, request: $request);
            FranceConnectLogoutHandler::clearFranceConnectSession(request: $request);
        }

        $this->deleteAccountMutation->deleteAccount(deleteType: $type, user: $user);

        return $this->redirect(url: $redirectUrl);
    }

    private function loginWithToken(
        Request $request,
        UserNotificationsConfiguration $userNotificationsConfiguration
    ): void {
        $user = $userNotificationsConfiguration->getUser();
        $userToken = new UsernamePasswordToken($user, null, $this->firewallName, $user->getRoles());
        $this->get(id: 'security.token_storage')->setToken($userToken);
        $logInEvent = new InteractiveLoginEvent(request: $request, authenticationToken: $userToken);
        $this->eventDispatcher->dispatch(event: $logInEvent, eventName: 'security.interactive_login');
    }

    private function getProjectsCount(User $user, ?User $loggedUser): int
    {
        $projectsRaw = $this->projectRepository->getByUser(user: $user, viewer: $loggedUser);

        return \count(value: $projectsRaw);
    }

    private function getEventsCount(User $user): int
    {
        return $this->eventRepository->countAllByUser(user: $user);
    }
}
