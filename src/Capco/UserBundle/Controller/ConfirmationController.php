<?php

namespace Capco\UserBundle\Controller;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\Resolver\Step\StepUrlResolver;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\AppBundle\Manager\ContributionManager;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\CommentRepository;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Service\Encryptor;
use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
use Capco\AppBundle\Service\ParticipationWorkflow\ProposalReconcillier;
use Capco\AppBundle\Service\ParticipationWorkflow\ReplyReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\VocalContributionReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\VotesReconcilier;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\PasswordResetService;
use Capco\UserBundle\Security\UserLoginService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ConfirmationController extends Controller
{
    public bool $login = true;

    public function __construct(
        private readonly UserLoginService $loginManager,
        private readonly PasswordResetService $passwordReset,
        private readonly RouterInterface $router,
        private readonly StepUrlResolver $stepUrlResolver,
        private readonly SessionInterface $session,
        private readonly ContributionManager $contributionManager,
        private readonly TranslatorInterface $translator,
        private readonly UserRepository $userRepo,
        private readonly AbstractStepRepository $stepRepo,
        private readonly CommentRepository $commentRepository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly SendInBluePublisher $sendInBluePublisher,
        private readonly ParticipantRepository $participantRepository,
        private readonly Encryptor $encryptor,
        private readonly ReplyReconcilier $replyReconcilier,
        private readonly VotesReconcilier $votesReconcilier,
        private readonly ProposalReconcillier $proposalReconcillier,
        private readonly VocalContributionReconcilier $vocalContributionReconcilier,
        private readonly string $firewallName
    ) {
        $this->login = true;
    }

    /**
     * @Route("/account/email_confirmation/{token}", name="account_confirm_email", requirements={"token"="[A-Za-z0-9\-_]{43}"}, options={"i18n" = false})
     * @Route("/email-confirmation/{token}", name="account_confirm_email_legacy", requirements={"token"="[A-Za-z0-9\-_]{43}"}, options={"i18n" = false})
     * @Route("/account/email_confirmation/{token}/{stepId}", name="account_confirm_email_step", requirements={"token"="[A-Za-z0-9\-_]{43}", "stepId"="[A-Za-z0-9+/=]+"}, options={"i18n" = false})
     */
    public function emailAction(Request $request, string $token, ?string $stepId = null): RedirectResponse
    {
        $step = $stepId ? $this->stepRepo->find(id: $stepId) : null;

        $response = new RedirectResponse(
            url: $step
            ? $this->stepUrlResolver->__invoke(step: $step)
            : $this->router->generate(name: 'app_homepage')
        );

        // We create a session for flashBag
        $flashBag = $this->session->getFlashBag();

        /** @var User $user */
        $user = $this->userRepo->findOneBy(criteria: ['confirmationToken' => $token]);

        if (!$user) {
            // We could not find a user with this token
            $flashBag->add(
                'success',
                $this->translator->trans(
                    id: 'global.alert.already_email_confirmed',
                    parameters: [],
                    domain: 'CapcoAppBundle'
                )
            );

            return $response;
        }

        $user->setEnabled(enabled: true);
        $user->setLastLogin(lastLogin: new \DateTime());
        $user->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: null);
        $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: null);

        $hasPublishedContributions = $this->confirmUser(user: $user);
        $this->reconcileParticipantContributions(request: $request, user: $user);

        $this->em->flush();
        if (null === $user->getPassword()) {
            $resetToken = $user->getResetPasswordToken();
            if (null === $resetToken) {
                return $this->redirectToRoute(route: 'capco_user_resetting_request');
            }

            return $this->redirectToRoute(route: 'capco_user_resetting_reset', parameters: [
                'token' => $resetToken,
            ]);
        }

        if ($user->isConsentInternalCommunication()) {
            $this->sendInBluePublisher->pushToSendinblue(method: 'addEmailToSendInBlue', args: ['email' => $user->getEmail()]);
        }
        if ($this->login) {
            $this->loginManager->loginUser(firewallName: $this->firewallName, user: $user);
        }

        $this->addConfirmationMessageToFlashbag(step: $step, hasPublishedContributions: $hasPublishedContributions);

        return $response;
    }

    /**
     * @Route("/account/new_email_confirmation/{token}", name="account_confirm_new_email", options={"i18n" = false})
     */
    public function newEmailAction(string $token): RedirectResponse
    {
        $response = new RedirectResponse(url: $this->router->generate(name: 'app_homepage'));

        // We create a session for flashBag
        $flashBag = $this->session->getFlashBag();

        $user = $this->userRepo->findUserByNewEmailConfirmationToken(token: $token);

        if (!$user) {
            // We could not find a user with this token
            $flashBag->add(
                'success',
                $this->translator->trans(
                    id: 'global.alert.already_email_confirmed',
                    parameters: [],
                    domain: 'CapcoAppBundle'
                )
            );

            return $response;
        }

        // We must confirm the user, in case he isn't verified yet
        // it happen when a user update his email without
        // confirming his first email.
        if (!$user->isEmailConfirmed()) {
            $newEmail = $user->getNewEmailToConfirm();
            $this->confirmUser(
                user: $user,
                confirm: static function (User $confirmedUser) use ($newEmail): void {
                    $confirmedUser->setEmail(email: $newEmail);
                    $confirmedUser->setNewEmailConfirmationToken(token: null);
                    $confirmedUser->setNewEmailToConfirm(email: null);
                    $confirmedUser->setConfirmationToken(confirmationToken: null);
                    $confirmedUser->setEnabled(enabled: true);
                    $confirmedUser->setConfirmedAccountAt(confirmedAccountAt: new \DateTime());
                }
            );
        } else {
            $user->setEmail($user->getNewEmailToConfirm());
            $user->setNewEmailConfirmationToken(null);
            $user->setNewEmailToConfirm(null);
        }

        $this->em->flush();

        if ($this->login) {
            $this->loginManager->loginUser(firewallName: $this->firewallName, user: $user);
        }

        $flashBag->add(
            'success',
            $this->translator->trans(id: 'global.alert.new_email_confirmed', parameters: [], domain: 'CapcoAppBundle')
        );

        return $response;
    }

    /**
     * @Route("/comment/email_confirmation/{token}", name="comment_confirm_email", options={"i18n" = false})
     */
    public function commentConfirmAnonymousEmail(string $token): RedirectResponse
    {
        $response = new RedirectResponse(url: $this->router->generate(name: 'app_homepage'));

        $flashBag = $this->session->getFlashBag();

        $comment = $this->commentRepository->findOneBy(criteria: ['confirmationToken' => $token]);

        if (!$comment) {
            $this->logger->error(message: __METHOD__ . ' : comment with token: ' . $token . 'was not found');

            // We could not find a comment with this token
            $flashBag->add(
                'error',
                $this->translator->trans(id: 'no-token-matching-comment', parameters: [], domain: 'CapcoAppBundle')
            );

            return $response;
        }

        $comment->setConfirmationToken(null);
        $this->em->flush();

        $flashBag->add(
            'success',
            $this->translator->trans(
                id: 'comment-email-confirm-waiting-for-moderation',
                parameters: [],
                domain: 'CapcoAppBundle'
            )
        );

        return $response;
    }

    /**
     * @Route("/participant/new_email_confirmation/{token}", name="participant_confirm_new_email", options={"i18n" = false})
     */
    public function confirmEmailParticipantAction(Request $request, string $token): RedirectResponse
    {
        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        $redirectUrl = RequestParameter::get(request: $request, key: 'redirectUrl');
        $homePageUrl = $this->router->generate(name: 'app_homepage');

        $responseUrl = $redirectUrl ?? $homePageUrl;
        $response = new RedirectResponse(url: $responseUrl);

        $participant = $this->participantRepository->findOneBy(criteria: ['newEmailConfirmationToken' => $token]);

        if (!$participant instanceof Participant) {
            return $response;
        }

        $participationCookies = RequestParameter::get(request: $request, key: 'participationCookies');
        $decryptedParticipationCookies = $this->encryptor->decryptData(encodedData: $participationCookies);
        $cookies = json_decode(json: $decryptedParticipationCookies, associative: true);

        $existingParticipant = $this->participantRepository->findOneBy(criteria: [
            'email' => $participant->getNewEmailToConfirm(),
            'confirmationToken' => null,
        ]);

        if (($cookies['replyCookie'] ?? null) && !$existingParticipant) {
            $decryptedReplyCookie = $this->encryptor->decryptData(encodedData: $cookies['replyCookie']);
            $replyCookie = Cookie::create(name: ParticipationCookieManager::REPLY_COOKIE, value: $decryptedReplyCookie, expire: (new \DateTime())->modify(modifier: '+1 year'), path: null, domain: null, secure: false, httpOnly: false);
            $response->headers->setCookie(cookie: $replyCookie);
        }

        if ($existingParticipant && $cookies['replyCookie']) {
            $this->replyReconcilier->reconcile(participant: $participant, contributorTarget: $existingParticipant);
            $this->replyReconcilier->updateParticipantInfos(existingParticipant: $existingParticipant, newParticipant: $participant);
            $this->em->flush();
            $jsonReplies = $this->replyReconcilier->getJSONReplies(participant: $existingParticipant);

            $replyCookie = Cookie::create(name: ParticipationCookieManager::REPLY_COOKIE, value: base64_encode(string: $jsonReplies), expire: (new \DateTime())->modify(modifier: '+1 year'), path: null, domain: null, secure: false, httpOnly: false);
            $response->headers->setCookie(cookie: $replyCookie);
        }

        if (($cookies['participantCookie'] ?? null) && !$existingParticipant) {
            $decryptedParticipantCookies = $this->encryptor->decryptData(encodedData: $cookies['participantCookie']);
            $participantCookie = Cookie::create(name: ParticipationCookieManager::PARTICIPANT_COOKIE, value: $decryptedParticipantCookies, expire: (new \DateTime())->modify(modifier: '+1 year'), path: null, domain: null, secure: false, httpOnly: false);
            $response->headers->setCookie(cookie: $participantCookie);
        }

        if ($existingParticipant && ($cookies['participantCookie'] ?? null)) {
            $this->votesReconcilier->reconcile(participant: $participant, contributorTarget: $existingParticipant);
            $this->vocalContributionReconcilier->reconcile(participant: $participant, contributorTarget: $existingParticipant);
            $this->votesReconcilier->updateParticipantInfos(existingParticipant: $existingParticipant, newParticipant: $participant);
            $decryptedParticipantCookies = $this->encryptor->decryptData(encodedData: $cookies['participantCookie']);
            $participantCookie = Cookie::create(name: ParticipationCookieManager::PARTICIPANT_COOKIE, value: $decryptedParticipantCookies, expire: (new \DateTime())->modify(modifier: '+1 year'), path: null, domain: null, secure: false, httpOnly: false);
            $response->headers->setCookie(cookie: $participantCookie);
            $this->em->flush();
        }

        if ($existingParticipant) {
            $existingParticipant->mergeAnonymizationActivity(source: $participant);
            if ($participant->isEmailConfirmed()) {
                $proposal = $participant->getProposals()->first();
                if ($proposal) {
                    $proposal->setParticipant(participant: $existingParticipant);
                    foreach ($proposal->getResponses() as $proposalResponse) {
                        $proposalResponse->setContributor($existingParticipant);
                    }
                }
                SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $existingParticipant, source: $participant, removeSource: true);
                $this->contributionManager->publishContributions(contributor: $existingParticipant);

                return $response;
            }

            $this->contributionManager->confirmAndPublish(
                contributor: $participant,
                confirm: function (Participant $confirmedParticipant) use ($existingParticipant): void {
                    $proposal = $confirmedParticipant->getProposals()->first();
                    if ($proposal) {
                        $existingParticipant->addProposal(proposal: $proposal);
                        foreach ($proposal->getResponses() as $proposalResponse) {
                            $proposalResponse->setContributor($existingParticipant);
                        }
                    }
                    SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $existingParticipant, source: $confirmedParticipant, removeSource: true);
                }
            );
            $this->contributionManager->publishContributions(contributor: $existingParticipant);

            return $response;
        }

        if ($participant->isEmailConfirmed()) {
            $participant->setEmail(email: $participant->getNewEmailToConfirm());
            $participant->setNewEmailConfirmationToken(newEmailConfirmationToken: null);
            $participant->setNewEmailToConfirm(newEmailToConfirm: null);
            $this->em->flush();

            return $response;
        }

        $this->contributionManager->confirmAndPublish(
            contributor: $participant,
            confirm: static function (Participant $confirmedParticipant): void {
                $confirmedParticipant->setEmail(email: $confirmedParticipant->getNewEmailToConfirm());
                $confirmedParticipant->setNewEmailConfirmationToken(newEmailConfirmationToken: null);
                $confirmedParticipant->setNewEmailToConfirm(newEmailToConfirm: null);
                $confirmedParticipant->setConfirmationToken(confirmationToken: null);
            }
        );
        $this->contributionManager->publishContributions(contributor: $participant);

        return $response;
    }

    /**
     * @Route("/preserve_account_data/{token}", name="preserve_account_data", options={"i18n" = false})
     */
    public function preserveAccountData(string $token): RedirectResponse
    {
        $response = new RedirectResponse(url: $this->router->generate(name: 'app_homepage'));
        $flashBag = $this->session->getFlashBag();

        $user = $this->userRepo->findOneBy(criteria: ['anonymizationReminderEmailToken' => $token]);

        if ($user) {
            $user->setLastLogin(lastLogin: new \DateTime());
            $user->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: null);
            $user->setAnonymizationEligibilityAt(anonymizationEligibilityAt: null);
            $this->em->flush();

            $flashBag->add(
                'success',
                $this->translator->trans(
                    id: 'preserve-data-toast-message',
                    parameters: [],
                    domain: 'CapcoAppBundle'
                )
            );

            return $response;
        }

        $participant = $this->participantRepository->findOneBy(criteria: ['anonymizationReminderEmailToken' => $token]);

        if (!$participant || $participant->isAnonymized() || null === $participant->getLastContributedAt()) {
            $flashBag->add(
                'danger',
                $this->translator->trans(
                    id: 'invalid-token',
                    parameters: [],
                    domain: 'CapcoAppBundle'
                )
            );

            return $response;
        }

        $participant->recordValidatedParticipation();
        $this->em->flush();

        $flashBag->add(
            'success',
            $this->translator->trans(
                id: 'preserve-data-toast-message',
                parameters: [],
                domain: 'CapcoAppBundle'
            )
        );

        return $response;
    }

    private function addConfirmationMessageToFlashbag(?AbstractStep $step, bool $hasPublishedContributions): void
    {
        $type = ($step && $step->isClosed()) ? 'danger' : 'success';
        $message = $step
            ? ($step->isOpen()
                ? 'confirmation-contribution-validation'
                : 'error-contribution-validation')
            : ($hasPublishedContributions
                ? 'global.alert.email_confirmed_with_republish'
                : 'global.alert.email_confirmed');

        $this->session->getFlashBag()->add(
            $type,
            $this->translator->trans(id: $message, parameters: [], domain: 'CapcoAppBundle')
        );
    }

    /**
     * Handle the confirmation of a user logic.
     */
    private function confirmUser(User $user, ?callable $confirm = null): bool
    {
        $hasPublishedPendingContributions = $this->contributionManager->confirmAndPublish(
            contributor: $user,
            confirm: $confirm ?? function (User $confirmedUser): void {
                $confirmedUser->setConfirmationToken(confirmationToken: null);
                $confirmedUser->setEnabled(enabled: true);
                $confirmedUser->setConfirmedAccountAt(confirmedAccountAt: new \DateTime());
                if (null === $confirmedUser->getPassword()) {
                    $this->passwordReset->prepareInitialPasswordRequest(user: $confirmedUser);
                }
            }
        );
        $hasPulishedContributions = $this->contributionManager->publishContributions(contributor: $user);

        return $hasPulishedContributions || $hasPublishedPendingContributions;
    }

    private function reconcileParticipantContributions(Request $request, User $user): void
    {
        $participantCookie = $request->cookies->get(key: ParticipationCookieManager::PARTICIPANT_COOKIE);
        if (!$participantCookie) {
            return;
        }

        $participant = $this->participantRepository->findByTokens(
            token: $participantCookie,
            base64Token: (string) base64_decode(string: $participantCookie)
        );

        if (!$participant instanceof Participant) {
            return;
        }

        if ($request->cookies->get(key: ParticipationCookieManager::REPLY_COOKIE)) {
            $this->replyReconcilier->reconcile(participant: $participant, contributorTarget: $user);
        }

        $wasParticipantUnconfirmed = !$participant->isEmailConfirmed();
        $transferredProposalIds = $this->proposalReconcillier->reconcile(participant: $participant, contributorTarget: $user);
        $this->votesReconcilier->reconcile(participant: $participant, contributorTarget: $user);
        $this->vocalContributionReconcilier->reconcile(participant: $participant, contributorTarget: $user);
        if ($wasParticipantUnconfirmed) {
            $this->contributionManager->publishPendingModerationProposalIds(proposalIds: $transferredProposalIds);
        }
    }
}
