<?php

namespace Capco\UserBundle\Controller;

use Capco\AppBundle\GraphQL\Resolver\User\UserResettingPasswordUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\User\UserResettingPasswordMessage;
use Capco\AppBundle\Manager\ContributionManager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\RecreatePasswordFormType;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\UserLoginService;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints\Email as EmailConstraint;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

class ResettingController extends AbstractController
{
    private const SESSION_EMAIL = 'user_send_resetting_email/email';

    public function __construct(
        private readonly TokenGenerator $tokenGenerator,
        private readonly MailerService $mailerService,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly FormFactoryInterface $formFactory,
        private readonly SessionInterface $session,
        private readonly RouterInterface $router,
        private readonly UserResettingPasswordUrlResolver $userResettingPasswordUrlResolver,
        private readonly TranslatorInterface $translator,
        private readonly Environment $twig,
        private readonly UserLoginService $loginManager,
        private readonly ContributionManager $contributionManager,
        private readonly string $firewallName
    ) {}

    public function requestAction(): Response
    {
        return $this->render(view: '@CapcoUser/Resetting/request.html.twig');
    }

    public function resetAction(Request $request, string $token): Response
    {
        $user = $this->userRepository->findOneBy(criteria: ['resetPasswordToken' => $token]);
        if (null === $user) {
            throw new NotFoundHttpException(message: sprintf('The user with "confirmation token" does not exist for value "%s"', $token));
        }
        if (
            !$user->isPasswordRequestNonExpired(
                ttl: $this->container->getParameter('user.resetting.token_ttl')
            )
        ) {
            return new RedirectResponse(url: $this->router->generate(name: 'capco_user_resetting_request'));
        }

        $form = $this->formFactory->create(type: RecreatePasswordFormType::class, data: $user);
        $form->handleRequest(request: $request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$user->isEmailConfirmed()) {
                $this->contributionManager->confirmAndPublish(
                    contributor: $user,
                    confirm: static function (User $confirmedUser): void {
                        $confirmedUser->setEnabled(enabled: true);
                        $confirmedUser->setConfirmationToken(confirmationToken: null);
                        $confirmedUser->setConfirmedAccountAt(confirmedAccountAt: new \DateTime());
                    }
                );
                $this->contributionManager->publishContributions(contributor: $user);
            }

            $this->entityManager->flush();
            $this->addFlash(
                type: 'user_success',
                message: $this->translator->trans(id: 'resetting.flash.success', parameters: [], domain: 'CapcoAppBundle')
            );

            $response = new RedirectResponse(url: $this->getRedirectionUrl(user: $user));
            $this->authenticateUser(user: $user, response: $response);

            return $response;
        }

        $render = $this->twig->render(name: '@CapcoUser/Resetting/reset.html.twig', context: [
            'token' => $token,
            'form' => $form->createView(),
        ]);
        $response = new Response();
        $response->setContent(content: $render);

        return $response;
    }

    /**
     * Request reset user password: submit form and send email.
     */
    public function sendEmailAction(Request $request): Response
    {
        $email = $request->request->get(key: 'email');
        $errors = $this->get(id: 'validator')->validate($email, new EmailConstraint());

        if (\count(value: $errors) > 0) {
            $render = $this->twig->render(name: '@CapcoUser/Resetting/request.html.twig', context: [
                'invalid_email' => $email,
            ]);

            return (new Response())->setContent(content: $render);
        }

        /** @var User $user */
        $user = $this->userRepository->findOneByCanonicalEmail(email: $email);

        if (
            null !== $user
            && !$user->isPasswordRequestNonExpired(
                ttl: $this->container->getParameter('user.resetting.token_ttl')
            )
        ) {
            if (null === $user->getResetPasswordToken()) {
                $token = $this->tokenGenerator->generateToken();
                $user->setResetPasswordToken(token: $token);
            }

            $this->session->set(name: static::SESSION_EMAIL, value: $email);

            $this->mailerService->createAndSendMessage(
                type: UserResettingPasswordMessage::class,
                element: $user,
                params: ['confirmationURL' => $this->userResettingPasswordUrlResolver->__invoke(user: $user)],
                recipient: $user
            );
            $user->setPasswordRequestedAt(passwordRequestedAt: new \DateTime());
            $this->entityManager->flush();
        }

        $this->session->set(name: static::SESSION_EMAIL, value: $email);

        return new RedirectResponse(url: $this->router->generate(name: 'capco_user_resetting_check_email'));
    }

    /**
     * Tell the user to check his email provider.
     */
    public function checkEmailAction(Request $request): Response
    {
        $email = $this->session->get(name: static::SESSION_EMAIL);
        $this->session->remove(name: static::SESSION_EMAIL);

        return $this->render(view: '@CapcoUser/Resetting/checkEmail.html.twig', parameters: ['email' => $email]);
    }

    /**
     * Generate the redirection url when the resetting is completed.
     */
    protected function getRedirectionUrl(UserInterface $user): string
    {
        return $this->router->generate(name: 'app_homepage');
    }

    /**
     * Authenticate a user with Symfony Security.
     */
    protected function authenticateUser(UserInterface $user, Response $response): void
    {
        try {
            $this->loginManager->loginUser(
                firewallName: $this->firewallName,
                user: $user
            );
        } catch (AccountStatusException) {
            // We simply do not authenticate users which do not pass the user
            // checker (not enabled, locked, etc.).
        }
    }
}
