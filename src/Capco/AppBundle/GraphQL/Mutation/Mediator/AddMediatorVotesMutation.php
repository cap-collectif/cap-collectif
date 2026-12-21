<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mediator;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\MediatorParticipantStep;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Exception\ContributorAlreadyUsedPhoneException;
use Capco\AppBundle\Form\ParticipantType;
use Capco\AppBundle\GraphQL\Mutation\ProposalVoteAccountHandler;
use Capco\AppBundle\GraphQL\Mutation\UpdateParticipantRequirementMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AddMediatorVotesMutation extends MediatorVotesMutation implements MutationInterface
{
    use MutationTrait;
    private readonly GlobalIdResolver $globalIdResolver;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        GlobalIdResolver $globalIdResolver,
        private readonly TokenGeneratorInterface $tokenGenerator,
        private readonly ProposalVoteAccountHandler $proposalVoteAccountHandler,
        private readonly Publisher $publisher,
        Manager $manager,
        private readonly FormFactoryInterface $formFactory,
        UpdateParticipantRequirementMutation $updateParticipantRequirementMutation,
        ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct(globalIdResolver: $globalIdResolver, manager: $manager, proposalSelectionVoteRepository: $proposalSelectionVoteRepository, proposalCollectVoteRepository: $proposalCollectVoteRepository, updateParticipantRequirementMutation: $updateParticipantRequirementMutation, entityManager: $entityManager);
        $this->globalIdResolver = $globalIdResolver;
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $argument, User $viewer): array
    {
        $this->formatInput(input: $argument);
        $mediatorId = $argument->offsetGet(offset: 'mediatorId');
        $stepId = $argument->offsetGet(offset: 'stepId');
        $proposals = $argument->offsetGet(offset: 'proposals');
        $participantInfos = $argument->offsetGet(offset: 'participantInfos');

        /** @var Mediator $mediator */
        $mediator = $this->getEntityByGlobalId(id: $mediatorId, viewer: $viewer, entityClass: Mediator::class);

        /** @var SelectionStep $step */
        $step = $this->getEntityByGlobalId(id: $stepId, viewer: $viewer, entityClass: SelectionStep::class);

        $checkboxes = $participantInfos['checkboxes'] ?? null;
        unset($participantInfos['checkboxes']);

        $participant = $this->getParticipant(participantInfos: $participantInfos);

        if ($participantInfos['phone'] ?? null) {
            try {
                $this->canReusePhone(step: $step, contributor: $participant, phone: $participantInfos['phone']);
                $participant->setPhoneConfirmed(phoneConfirmed: true);
            } catch (ContributorAlreadyUsedPhoneException) {
                $this->entityManager->remove($participant);
                $this->entityManager->flush();

                return [
                    'errors' => [
                        ['field' => 'phone', 'message' => $this->translator->trans(id: 'PHONE_ALREADY_USED_BY_ANOTHER_USER')],
                    ],
                ];
            }
        }

        if ($checkboxes) {
            $this->handleCheckboxes(participant: $participant, checkboxes: $checkboxes);
        }

        $mediatorParticipantStep = (new MediatorParticipantStep())->setStep(step: $step)->setParticipant(participant: $participant)->setMediator(mediator: $mediator);
        $this->entityManager->persist($mediatorParticipantStep);

        foreach ($proposals as $proposalId) {
            $proposal = $this->getEntityByGlobalId(id: $proposalId, viewer: $viewer, entityClass: Proposal::class);

            $proposalSelectionVote = (new ProposalSelectionVote())
                ->setProposal(proposal: $proposal)
                ->setSelectionStep(selectionStep: $step)
                ->setMediator(mediator: $mediator)
            ;

            $proposalSelectionVote->setParticipant(participant: $participant);

            $this->entityManager->persist($proposalSelectionVote);
            $this->entityManager->flush();
        }

        $this->proposalVoteAccountHandler->checkIfMediatorParticipantVotesAreStillAccounted(
            step: $step,
            mediator: $mediator,
            participant: $participant,
            viewer: $viewer,
            hasNewVotes: [] !== $proposals
        );

        $this->entityManager->flush();

        $cleanParticipantInfos = array_filter(array: $participantInfos);
        $canBeProcessed = (1 === \count(value: $cleanParticipantInfos) && isset($cleanParticipantInfos['email']) && [] === $proposals);
        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::MEDIATOR_NOTIFICATION_PUB_PARTICIPANT,
            message: new Message(body: json_encode(value: [
                'participantId' => $participant->getId(),
                'mediatorId' => $mediator->getId(),
                'canBeProcessed' => $canBeProcessed,
            ]))
        );

        return ['mediator' => $mediator, 'participant' => $participant];
    }

    private function getEntityByGlobalId(string $id, ?User $viewer, string $entityClass): object
    {
        $entity = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        if (!$entity instanceof $entityClass) {
            throw new \RuntimeException(message: "{$entityClass} not found for id: {$id}");
        }

        return $entity;
    }

    private function getParticipant(array $participantInfos): Participant
    {
        $participant = new Participant();
        $participant->setConsentPrivacyPolicy(consentPrivacyPolicy: true);
        $participantInfos['token'] = $this->tokenGenerator->generateToken();
        $form = $this->formFactory->create(type: ParticipantType::class, data: $participant);
        $form->submit(submittedData: $participantInfos, clearMissing: false);

        if (!$form->isValid()) {
            throw new UserError(message: 'Participant infos invalid');
        }

        $this->entityManager->persist($participant);
        $this->entityManager->flush();

        return $participant;
    }
}
