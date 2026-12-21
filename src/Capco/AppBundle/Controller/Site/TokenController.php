<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractUserToken;
use Capco\AppBundle\Entity\ActionToken;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\GraphQL\Resolver\Debate\DebateUrlResolver;
use Capco\AppBundle\Manager\TokenManager;
use Capco\AppBundle\Repository\ActionTokenRepository;
use Capco\AppBundle\Repository\Debate\DebateAnonymousArgumentRepository;
use Capco\AppBundle\Repository\Debate\DebateVoteTokenRepository;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\UserLoginService;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class TokenController extends AbstractController
{
    public function __construct(
        private readonly UserLoginService $loginManager,
        private readonly DebateUrlResolver $debateUrlResolver,
        private readonly DebateVoteTokenRepository $debateVoteTokenRepository,
        private readonly LoggerInterface $logger,
        private readonly TranslatorInterface $translator,
        private readonly TokenManager $tokenManager,
        private readonly string $firewallName
    ) {}

    /**
     * @Route("/voteByToken", name="capco_app_debate_vote_by_token", options={"i18n" = false})
     */
    public function voteByToken(Request $request): RedirectResponse
    {
        $tokenId = RequestParameter::get(request: $request, key: 'token') ?? '';
        $voteToken = $this->debateVoteTokenRepository->find(id: $tokenId);
        if (null === $voteToken) {
            $this->logger->info(message: "invalid token {$tokenId} used to vote on debate");
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: 'invalid-token', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'app_homepage');
        }

        if (self::isTokenConsumed(token: $voteToken)) {
            $this->logger->info(message: "already used token {$tokenId} used to vote on debate");
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: 'already-used-token', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->connectAndRedirectToDebate(
                debate: $voteToken->getDebate(),
                user: $voteToken->getUser()
            );
        }

        try {
            $debateVote = $this->tokenManager->consumeVoteToken(
                voteToken: $voteToken,
                value: RequestParameter::get(request: $request, key: 'value') ?? ''
            );
        } catch (\RuntimeException $exception) {
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: $exception->getMessage(), parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->connectAndRedirectToDebate(
                debate: $voteToken->getDebate(),
                user: $voteToken->getUser()
            );
        }

        $this->addFlash(
            type: 'success',
            message: $this->translator->trans(id: 'vote.add_success', parameters: [], domain: 'CapcoAppBundle')
        );

        return $this->connectAndRedirectToDebate(debate: $debateVote->getDebate(), user: $debateVote->getUser());
    }

    /**
     * @Route("/actionToken", name="capco_app_action_token", options={"i18n" = false})
     */
    public function consumeActionToken(
        Request $request,
        ActionTokenRepository $repository
    ): Response {
        $tokenId = RequestParameter::get(request: $request, key: 'token') ?? '';
        $token = $repository->find(id: $tokenId);
        if (null === $token) {
            $this->logger->info(message: __METHOD__ . " : invalid token {$tokenId}");
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: 'invalid-token', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'app_homepage');
        }

        if (self::isTokenConsumed(token: $token)) {
            $this->logger->info(message: "already used token {$tokenId} used to make action");
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: 'already-used-token', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'app_homepage');
        }

        try {
            $successMessage = $this->tokenManager->consumeActionToken(actionToken: $token);
        } catch (\RuntimeException $exception) {
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: $exception->getMessage(), parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'app_homepage');
        }

        return $this->createSuccessResponse(successMessage: $successMessage, token: $token);
    }

    /**
     * @Route("/publishDebateArgument", name="capco_app_debate_publish_argument", options={"i18n" = false})
     */
    public function publishArgument(
        EntityManagerInterface $entityManager,
        DebateAnonymousArgumentRepository $repository,
        Indexer $indexer,
        Request $request
    ): RedirectResponse {
        $token = RequestParameter::get(request: $request, key: 'token') ?? '';

        /** @var DebateAnonymousArgument $argument */
        $argument = $repository->findOneByToken($token);
        if (null === $argument) {
            $this->logger->info(message: "invalid token {$token} used to publish argument");
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: 'invalid-token', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'app_homepage');
        }

        if ($argument->isPublished()) {
            $this->addFlash(
                type: 'danger',
                message: $this->translator->trans(id: 'argument.published.already', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToDebate(debate: $argument->getDebate());
        }

        if (
            !$argument
                ->getDebate()
                ->getStep()
                ->isOpen()
        ) {
            $this->addFlash(type: 'danger', message: $this->translator->trans(id: 'error-contribution-validation', parameters: [], domain: 'CapcoAppBundle'));

            return $this->redirectToDebate(debate: $argument->getDebate());
        }

        $argument->setPublishedAt(publishedAt: new \DateTime());
        $entityManager->flush();
        $indexer->index(entityFQN: ClassUtils::getclass(object: $argument), identifier: $argument->getId());
        $indexer->finishBulk();
        $this->addFlash(
            type: 'success',
            message: $this->translator->trans(id: 'argument.published.confirmation', parameters: [], domain: 'CapcoAppBundle')
        );

        return $this->redirectToDebate(debate: $argument->getDebate());
    }

    /**
     * @Route("/unsubscribeAnonymous", name="capco_app_unsubscribe_anonymous", options={"i18n" = false})
     */
    public function unsubscribeAnonymous(
        EntityManagerInterface $entityManager,
        DebateAnonymousArgumentRepository $argumentRepository,
        ParticipantRepository $participantRepository,
        Request $request
    ): Response {
        $email = RequestParameter::get(request: $request, key: 'email');
        $token = RequestParameter::get(request: $request, key: 'token');
        $argument = $argumentRepository->findOneBy(criteria: ['email' => $email, 'token' => $token]);
        if (null === $argument) {
            $participant = $participantRepository->findOneBy(criteria: ['email' => $email, 'token' => $token]);
            if (null === $participant) {
                $this->logger->info(
                    message: __METHOD__ . ' : invalid token and email : ' . $email . ' - ' . $token . '}'
                );
                $this->addFlash(
                    type: 'danger',
                    message: $this->translator->trans(id: 'invalid-token', parameters: [], domain: 'CapcoAppBundle')
                );

                return $this->redirectToRoute(route: 'app_homepage');
            }
            $participant->setConsentInternalCommunication(consentInternalCommunication: false);
        }
        $arguments = $argumentRepository->findBy(criteria: ['email' => $email]);

        foreach ($arguments as $argument) {
            $argument->setConsentInternalCommunication(false);
        }

        $entityManager->flush();

        return $this->render(view: '@CapcoApp/User/unsubscribe.html.twig', parameters: ['redirectUrl' => null]);
    }

    private function createSuccessResponse(string $successMessage, ActionToken $token): Response
    {
        if ('unsubscribe.success' === $successMessage) {
            $redirect = $this->generateUrl(
                route: 'capco_profile_edit',
                parameters: [],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            );
            $redirect .= '#notifications';

            return $this->connect(
                response: $this->render(view: '@CapcoApp/User/unsubscribe.html.twig', parameters: ['redirectUrl' => $redirect]),
                user: $token->getUser()
            );
        }

        return $this->redirectToRoute(route: 'app_homepage');
    }

    private function connectAndRedirectToDebate(Debate $debate, User $user): RedirectResponse
    {
        return $this->connect(response: $this->redirectToDebate(debate: $debate), user: $user);
    }

    private function connectAndRedirectToProfile(User $user): RedirectResponse
    {
        return $this->connect(response: $this->redirectToRoute(route: 'capco_profile_edit'), user: $user);
    }

    private function connect(Response $response, User $user): Response
    {
        if (null === $this->getUser()) {
            $this->loginManager->loginUser(firewallName: $this->firewallName, user: $user);
        }

        return $response;
    }

    private function redirectToDebate(Debate $debate): RedirectResponse
    {
        return $this->redirect(url: $this->debateUrlResolver->__invoke(debate: $debate));
    }

    private static function isTokenConsumed(AbstractUserToken $token): bool
    {
        // unsubscribe token can be reused
        if ($token instanceof ActionToken && ActionToken::UNSUBSCRIBE === $token->getAction()) {
            return false;
        }

        return null !== $token->getConsumptionDate();
    }
}
