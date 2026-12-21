<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mediator;

use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Exception\ContributorAlreadyUsedPhoneException;
use Capco\AppBundle\Form\ParticipantType;
use Capco\AppBundle\GraphQL\Mutation\ProposalVoteAccountHandler;
use Capco\AppBundle\GraphQL\Mutation\UpdateParticipantRequirementMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\MediatorParticipantStepRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class UpdateMediatorVotesMutation extends MediatorVotesMutation implements MutationInterface
{
    use MutationTrait;
    private readonly GlobalIdResolver $globalIdResolver;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        GlobalIdResolver $globalIdResolver,
        private readonly ProposalVoteAccountHandler $proposalVoteAccountHandler,
        Manager $manager,
        private readonly FormFactoryInterface $formFactory,
        UpdateParticipantRequirementMutation $updateParticipantRequirementMutation,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly TranslatorInterface $translator,
        private readonly MediatorParticipantStepRepository $mediatorParticipantStepRepository,
    ) {
        parent::__construct(globalIdResolver: $globalIdResolver, manager: $manager, proposalSelectionVoteRepository: $proposalSelectionVoteRepository, proposalCollectVoteRepository: $proposalCollectVoteRepository, updateParticipantRequirementMutation: $updateParticipantRequirementMutation, entityManager: $this->entityManager);
        $this->globalIdResolver = $globalIdResolver;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ContributorAlreadyUsedPhoneException
     */
    public function __invoke(Argument $argument, User $viewer): array
    {
        $this->formatInput(input: $argument);
        $mediatorId = $argument->offsetGet(offset: 'mediatorId');
        $participantId = $argument->offsetGet(offset: 'participantId');
        $proposalsId = $argument->offsetGet(offset: 'proposals');
        $participantInfos = $argument->offsetGet(offset: 'participantInfos');

        $mediator = $this->globalIdResolver->resolve(uuidOrGlobalId: $mediatorId, userOrAnon: $viewer);
        $participant = $this->globalIdResolver->resolve(uuidOrGlobalId: $participantId, userOrAnon: $viewer);
        if (
            !$mediator instanceof Mediator || $mediator->getUser() !== $viewer
            || !$participant instanceof Participant
            || !$this->mediatorParticipantStepRepository->findOneBy(criteria: ['mediator' => $mediator, 'participant' => $participant])
        ) {
            throw new UserError(message: 'This participant is not assigned to this mediator.');
        }

        $step = $mediator->getStep();
        if (!$step instanceof SelectionStep) {
            throw new UserError(message: 'This mediator is not assigned to a selection step.');
        }

        $checkboxes = $participantInfos['checkboxes'] ?? null;
        unset($participantInfos['checkboxes']);
        if ($checkboxes) {
            $this->handleCheckboxes(participant: $participant, checkboxes: $checkboxes);
        }

        $currentVotes = $this->proposalSelectionVoteRepository->findBy(criteria: [
            'mediator' => $mediator,
            'participant' => $participant,
        ]);

        $this->removeOldVotes(currentVotes: $currentVotes, updatedProposalsId: $proposalsId);

        if ($participantInfos['phone'] ?? null) {
            try {
                $this->canReusePhone(step: $step, contributor: $participant, phone: $participantInfos['phone']);
                $participant->setPhoneConfirmed(phoneConfirmed: true);
            } catch (ContributorAlreadyUsedPhoneException) {
                return [
                    'errors' => [
                        ['field' => 'phone', 'message' => $this->translator->trans(id: 'PHONE_ALREADY_USED_BY_ANOTHER_USER')],
                    ],
                ];
            }
        }

        $this->updateParticipantInfos(participant: $participant, participantInfos: $participantInfos);
        $hasNewVotes = $this->addNewVotes(currentVotes: $currentVotes, updatedProposalsId: $proposalsId, viewer: $viewer, mediator: $mediator, step: $step, participant: $participant);
        $this->proposalVoteAccountHandler->checkIfMediatorParticipantVotesAreStillAccounted(
            step: $step,
            mediator: $mediator,
            participant: $participant,
            viewer: $viewer,
            hasNewVotes: $hasNewVotes
        );

        $this->entityManager->flush();

        return ['mediator' => $mediator, 'participant' => $participant];
    }

    public function updateParticipantInfos(Participant $participant, $participantInfos): void
    {
        $previousEmail = $participant->getEmail();
        $form = $this->formFactory->create(type: ParticipantType::class, data: $participant);
        $form->submit(submittedData: $participantInfos, clearMissing: false);
        if (!$form->isValid()) {
            throw new UserError(message: 'Participant infos invalid');
        }
        if ($participant->getEmail() && $participant->getEmail() !== $previousEmail) {
            $participant->setConfirmationToken(confirmationToken: null);
            $participant->setNewEmailToConfirm(newEmailToConfirm: null);
            $participant->setNewEmailConfirmationToken(newEmailConfirmationToken: null);
        }
        $this->entityManager->flush();
    }

    private function addVote(
        Proposal $proposal,
        Mediator $mediator,
        ?AbstractStep $step,
        Participant $participant
    ): void {
        $proposalSelectionVote = (new ProposalSelectionVote())
            ->setProposal(proposal: $proposal)
            ->setMediator(mediator: $mediator)
            ->setSelectionStep($step)
        ;

        $proposalSelectionVote->setParticipant($participant);

        $this->entityManager->persist($proposalSelectionVote);
        $this->entityManager->flush();
    }

    private function removeOldVotes(array $currentVotes, $updatedProposalsId): void
    {
        /** * @var ProposalSelectionVote $vote */
        foreach ($currentVotes as $vote) {
            $currentVoteProposalId = GlobalId::toGlobalId(type: 'Proposal', id: $vote->getProposal()->getId());
            $isOldVote = !\in_array(needle: $currentVoteProposalId, haystack: $updatedProposalsId);
            if (!$isOldVote) {
                continue;
            }
            $this->entityManager->remove($vote);
        }
        $this->entityManager->flush();
    }

    private function addNewVotes(
        array $currentVotes,
        array $updatedProposalsId,
        ?User $viewer,
        Mediator $mediator,
        ?AbstractStep $step,
        Participant $participant
    ): bool {
        $currentProposalsId = [];

        foreach ($currentVotes as $key => $vote) {
            $currentProposalsId[$key] = GlobalId::toGlobalId(type: 'Proposal', id: $vote->getProposal()->getId());
        }

        $hasNewVotes = false;
        foreach ($updatedProposalsId as $updatedProposalId) {
            $isNewVote = !\in_array(needle: $updatedProposalId, haystack: $currentProposalsId);
            if (!$isNewVote) {
                continue;
            }
            $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $updatedProposalId, userOrAnon: $viewer);
            $this->addVote(proposal: $proposal, mediator: $mediator, step: $step, participant: $participant);
            $hasNewVotes = true;
        }

        return $hasNewVotes;
    }
}
