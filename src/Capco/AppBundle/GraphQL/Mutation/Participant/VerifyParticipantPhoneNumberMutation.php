<?php

namespace Capco\AppBundle\GraphQL\Mutation\Participant;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Enum\PhoneReconciliationMode;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Fetcher\SmsProviderFetcher;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\Interfaces\SmsProviderInterface;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Capco\AppBundle\Repository\ParticipantPhoneVerificationSmsRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ParticipationWorkflow\PhoneContributorResolver;
use Capco\AppBundle\Service\ParticipationWorkflow\ProposalReconcillier;
use Capco\AppBundle\Service\ParticipationWorkflow\ReplyReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\VocalContributionReconcilier;
use Capco\AppBundle\Service\ParticipationWorkflow\VotesReconcilier;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\UserLoginService;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\Security\Http\SecurityEvents;

class VerifyParticipantPhoneNumberMutation implements MutationInterface
{
    use MutationTrait;

    public const PHONE_ALREADY_CONFIRMED = 'PHONE_ALREADY_CONFIRMED';
    private SmsProviderInterface $smsProvider;

    public function __construct(
        private EntityManagerInterface $entityManager,
        SmsProviderFetcher $smsProviderFactory,
        private ParticipantPhoneVerificationSmsRepository $participantPhoneVerificationSmsRepository,
        private KernelInterface $kernel,
        private ParticipantHelper $participantHelper,
        private PhoneContributorResolver $phoneContributorResolver,
        private ReplyReconcilier $replyReconcilier,
        private VotesReconcilier $votesReconcilier,
        private ProposalReconcillier $proposalReconcillier,
        private VocalContributionReconcilier $vocalContributionReconcilier,
        private UserLoginService $loginManager,
        private TokenStorageInterface $tokenStorage,
        private RequestStack $requestStack,
        private EventDispatcherInterface $eventDispatcher,
        private string $firewallName
    ) {
        $this->smsProvider = $smsProviderFactory->fetch();
    }

    /**
     * @return array{'errorCode': null|string, 'participant': null|Participant, 'reconciliationMode': string}
     */
    public function __invoke(Argument $input): array
    {
        $env = $this->kernel->getEnvironment();
        $this->formatInput(input: $input);

        $base64Token = $input->offsetGet(offset: 'token');

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $base64Token);
        } catch (ParticipantNotFoundException $e) {
            throw new UserError(message: $e->getMessage());
        }

        if ($participant->isPhoneConfirmed()) {
            return [
                'errorCode' => self::PHONE_ALREADY_CONFIRMED,
                'participant' => $participant,
                'reconciliationMode' => PhoneReconciliationMode::NONE,
            ];
        }

        $code = $input->offsetGet(offset: 'code');
        $phone = $participant->getPhone();

        if ('test' !== $env) {
            $verifyErrorCode = $this->smsProvider->verifySms(phone: $phone, code: $code);
            if ($verifyErrorCode) {
                return [
                    'errorCode' => $verifyErrorCode,
                    'participant' => $participant,
                    'reconciliationMode' => PhoneReconciliationMode::NONE,
                ];
            }
        }

        $participant->setPhoneConfirmed(phoneConfirmed: true);

        if ('test' !== $env) {
            $participantPhoneVerif = $this->participantPhoneVerificationSmsRepository->findMostRecentSms(entity: $participant);
            $participantPhoneVerif->setApproved();
        }

        $matchedUser = $this->phoneContributorResolver->findConfirmedUserByPhone(contributor: $participant);
        if ($matchedUser instanceof User) {
            $this->entityManager->flush();
            $this->authenticateUser(user: $matchedUser);

            return [
                'errorCode' => null,
                'participant' => null,
                'reconciliationMode' => PhoneReconciliationMode::USER_AUTHENTICATED,
            ];
        }

        $matchedParticipant = $this->phoneContributorResolver->findConfirmedParticipantByPhone(contributor: $participant);
        if ($matchedParticipant instanceof Participant) {
            $this->reconcileParticipantContributions(participant: $participant, contributorTarget: $matchedParticipant);
            $this->replyReconcilier->updateParticipantInfos(existingParticipant: $matchedParticipant, newParticipant: $participant);
            $this->transferPhoneVerificationSms(sourceParticipant: $participant, targetParticipant: $matchedParticipant);
            SkippedOptionalRequirementsHelper::flush(em: $this->entityManager, contributor: $matchedParticipant, source: $participant, removeSource: true);

            return [
                'errorCode' => null,
                'participant' => $matchedParticipant,
                'reconciliationMode' => PhoneReconciliationMode::PARTICIPANT_MERGED,
            ];
        }

        $this->entityManager->flush();

        return [
            'errorCode' => null,
            'participant' => $participant,
            'reconciliationMode' => PhoneReconciliationMode::NONE,
        ];
    }

    private function authenticateUser(User $user): void
    {
        $this->loginManager->loginUser(firewallName: $this->firewallName, user: $user);

        $request = $this->requestStack->getCurrentRequest();
        $token = $this->tokenStorage->getToken();

        if (!$request || !$token) {
            return;
        }

        $event = new InteractiveLoginEvent(request: $request, authenticationToken: $token);
        $this->eventDispatcher->dispatch(event: $event, eventName: SecurityEvents::INTERACTIVE_LOGIN);
    }

    private function reconcileParticipantContributions(Participant $participant, ContributorInterface $contributorTarget): void
    {
        $this->replyReconcilier->reconcile(participant: $participant, contributorTarget: $contributorTarget);
        $this->proposalReconcillier->reconcile(participant: $participant, contributorTarget: $contributorTarget);
        $this->votesReconcilier->reconcile(participant: $participant, contributorTarget: $contributorTarget);
        $this->vocalContributionReconcilier->reconcile(participant: $participant, contributorTarget: $contributorTarget);
    }

    private function transferPhoneVerificationSms(Participant $sourceParticipant, Participant $targetParticipant): void
    {
        $phoneVerificationSmsList = $this->participantPhoneVerificationSmsRepository->findBy(criteria: [
            'participant' => $sourceParticipant,
        ]);

        foreach ($phoneVerificationSmsList as $phoneVerificationSms) {
            $phoneVerificationSms->setParticipant(participant: $targetParticipant);
        }
    }
}
