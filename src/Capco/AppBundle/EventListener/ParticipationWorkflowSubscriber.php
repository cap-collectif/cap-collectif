<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Capco\AppBundle\Repository\ParticipantPhoneVerificationSmsRepository;
use Capco\AppBundle\Repository\VocalContributionRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ParticipationWorkflow\ProposalReconcillier;
use Capco\AppBundle\Service\ParticipationWorkflow\ReplyReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\VocalContributionReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\VotesReconcilier;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\Security\Http\SecurityEvents;

class ParticipationWorkflowSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ReplyReconcilier $replyReconcilier,
        private readonly EntityManagerInterface $em,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly ParticipantHelper $participantHelper,
        private readonly VotesReconcilier $votesReconcilier,
        private readonly ProposalReconcillier $proposalReconcillier,
        private readonly VocalContributionReconcilier $vocalContributionReconcilier,
        private readonly VocalContributionRepository $vocalContributionRepository,
        private readonly ParticipantPhoneVerificationSmsRepository $participantPhoneVerificationSmsRepository
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            SecurityEvents::INTERACTIVE_LOGIN => 'reconcilingContributions',
            KernelEvents::RESPONSE => 'removeParticipationCookies',
        ];
    }

    public function reconcilingContributions(InteractiveLoginEvent $event): void
    {
        $request = $event->getRequest();

        $participantTokenBase64 = $request->cookies->get(key: 'CapcoParticipant');

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $participantTokenBase64);
        } catch (ParticipantNotFoundException) {
            return;
        }

        $viewer = $event->getAuthenticationToken()->getUser();
        if (!$viewer instanceof User) {
            return;
        }

        $anonRepliesCookie = $request->cookies->get(key: 'CapcoAnonReply');

        if ($anonRepliesCookie && $participant) {
            $this->replyReconcilier->reconcile(participant: $participant, contributorTarget: $viewer);
        }

        if ($participant) {
            $this->proposalReconcillier->reconcile(participant: $participant, contributorTarget: $viewer);
        }

        $this->votesReconcilier->reconcile(participant: $participant, contributorTarget: $viewer);
        $this->vocalContributionReconcilier->reconcile(participant: $participant, contributorTarget: $viewer);

        $hasVotes = $participant->getVotes()->count() > 0;
        $hasReplies = $participant->getReplies()->count() > 0;
        $hasProposals = $participant->getProposals()->count() > 0;
        $hasVocalContributions = 0 < \count(value: $this->vocalContributionRepository->findBy(criteria: ['participant' => $participant]));

        if ($hasVotes || $hasReplies || $hasProposals || $hasVocalContributions) {
            return;
        }

        $this->removePhoneVerificationSms(participant: $participant);
        SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $viewer, source: $participant, removeSource: true);
    }

    public function removeParticipationCookies(ResponseEvent $event): void
    {
        $currentUser = $this->tokenStorage->getToken()?->getUser();
        $isAuthenticated = $currentUser instanceof UserInterface;

        if (!$isAuthenticated) {
            return;
        }

        $response = $event->getResponse();
        $response->headers->clearCookie(name: 'CapcoAnonReply');
        $response->headers->clearCookie(name: 'CapcoParticipant');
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
