<?php

declare(strict_types=1);

namespace Capco\UserBundle\Controller;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Capco\AppBundle\Repository\ParticipantPhoneVerificationSmsRepository;
use Capco\AppBundle\Service\Encryptor;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ParticipationWorkflow\ProposalReconcillier;
use Capco\AppBundle\Service\ParticipationWorkflow\ReplyReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\VocalContributionReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\VotesReconcilier;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Authenticator\MagicLinkAuthenticator;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\Security\Http\SecurityEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

class MagicLinkController extends AbstractController
{
    public function __construct(
        private readonly MagicLinkAuthenticator $magicLinkAuthenticator,
        private readonly LoggerInterface $logger,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly Encryptor $encryptor,
        private readonly ReplyReconcilier $replyReconcilier,
        private readonly ParticipantHelper $participantHelper,
        private readonly EntityManagerInterface $em,
        private readonly VotesReconcilier $votesReconcilier,
        private readonly TranslatorInterface $translator,
        private readonly ProposalReconcillier $proposalReconcillier,
        private readonly VocalContributionReconcilier $vocalContributionReconcilier,
        private readonly ParticipantPhoneVerificationSmsRepository $participantPhoneVerificationSmsRepository
    ) {}

    /**
     * @Route("/magic-link/{token}", name="capco_magic_link", methods={"GET"}, options={"i18n" = false})
     *
     * @throws \JsonException|ParticipantNotFoundException
     */
    public function magicLinkAction(Request $request, string $token): Response
    {
        try {
            $securityToken = $this->magicLinkAuthenticator->authenticateToken(token: $token);
            $redirectUrl = $this->magicLinkAuthenticator->getRedirectUrl();
        } catch (\Throwable $th) {
            $this->logger->error(message: $th->getMessage());
            $this->addFlash(type: 'danger', message: $this->translator->trans(id: 'invalid-token'));

            return $this->redirectToRoute(route: 'app_homepage');
        }

        $this->tokenStorage->setToken(token: $securityToken);

        $errorResponse = $this->handleParticipationCookies(request: $request, securityToken: $securityToken);
        if ($errorResponse) {
            return $errorResponse;
        }

        $event = new InteractiveLoginEvent(request: $request, authenticationToken: $securityToken);
        $this->eventDispatcher->dispatch(event: $event, eventName: SecurityEvents::INTERACTIVE_LOGIN);

        return $redirectUrl ? $this->redirect(url: $redirectUrl) : $this->redirectToRoute(route: 'app_homepage');
    }

    private function handleParticipationCookies(Request $request, TokenInterface $securityToken): ?Response
    {
        $participationCookies = RequestParameter::get(request: $request, key: 'participationCookies');
        if (!$participationCookies) {
            return null;
        }

        $decryptedParticipationCookies = $this->encryptor->decryptData(encodedData: $participationCookies);
        $cookies = json_decode(json: $decryptedParticipationCookies, associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);

        $decryptedParticipantCookie = ($cookies['participantCookie'] ?? null)
            ? $this->encryptor->decryptData(encodedData: $cookies['participantCookie'])
            : null;

        if (!$decryptedParticipantCookie) {
            return null;
        }

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $decryptedParticipantCookie);
        } catch (ParticipantNotFoundException) {
            $this->addFlash(type: 'danger', message: $this->translator->trans(id: 'invalid-token'));

            return $this->redirectToRoute(route: 'app_homepage');
        }

        $this->tokenStorage->setToken(token: $securityToken);
        $viewer = $this->tokenStorage->getToken()->getUser();
        if (!$viewer instanceof User) {
            return null;
        }

        $this->votesReconcilier->reconcile(participant: $participant, contributorTarget: $viewer);
        $this->proposalReconcillier->reconcile(participant: $participant, contributorTarget: $viewer);
        $this->vocalContributionReconcilier->reconcile(participant: $participant, contributorTarget: $viewer);

        $decryptedReplyCookie = ($cookies['replyCookie'] ?? null)
            ? $this->encryptor->decryptData(encodedData: $cookies['replyCookie'])
            : null;

        if ($decryptedReplyCookie) {
            $this->replyReconcilier->reconcile(participant: $participant, contributorTarget: $viewer);
        }

        $this->removePhoneVerificationSms(participant: $participant);
        SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $viewer, source: $participant, removeSource: true);

        return null;
    }

    private function removePhoneVerificationSms(Participant $participant): void
    {
        $phoneVerificationSmsList = $this->participantPhoneVerificationSmsRepository->findBy(criteria: [
            'participant' => $participant,
        ]);

        foreach ($phoneVerificationSmsList as $phoneVerificationSms) {
            $this->em->remove($phoneVerificationSms);
        }
    }
}
