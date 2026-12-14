<?php

namespace Capco\AppBundle\Service\ParticipationWorkflow;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class ReplyReconcilier extends ContributionsReconcilier
{
    public function __construct(
        EntityManagerInterface $em,
        private readonly ReplyRepository $replyRepository,
        private readonly QuestionnaireRepository $questionnaireRepository
    ) {
        parent::__construct(em: $em);
    }

    public function reconcile(Participant $participant, ContributorInterface $contributorTarget): void
    {
        $this->disableCompletionStatusFilter();

        $questionnaires = $this->questionnaireRepository->getWithRepliesByParticipant(participant: $participant);

        foreach ($questionnaires as $questionnaire) {
            $step = $questionnaire->getStep();

            if ($step->isClosed()) {
                continue;
            }

            if (!$this->canReconcileForStep(step: $step, participant: $participant, contributorTarget: $contributorTarget)) {
                continue;
            }

            $this->reconcileRepliesByQuestionnaire(questionnaire: $questionnaire, participant: $participant, contributorTarget: $contributorTarget);
        }

        SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $contributorTarget, source: $participant);
    }

    public function getJSONReplies(Participant $participant): string
    {
        $this->disableCompletionStatusFilter();

        $questionnaires = $this->questionnaireRepository->getWithRepliesByParticipant(participant: $participant);

        $questionnairesJSON = [];

        foreach ($questionnaires as $questionnaire) {
            $questionnaireGlobalId = GlobalId::toGlobalId(type: 'Questionnaire', id: $questionnaire->getId());
            $replies = $this->replyRepository->findBy(criteria: ['questionnaire' => $questionnaire, 'participant' => $participant]);

            $formattedReplies = [];
            foreach ($replies as $reply) {
                $formattedReplies[] = ['replyId' => GlobalId::toGlobalId(type: 'Reply', id: $reply->getId()), 'token' => $participant->getToken()];
            }

            $questionnairesJSON[$questionnaireGlobalId] = $formattedReplies;
        }

        return json_encode(value: $questionnairesJSON) ?: '';
    }

    private function reconcileRepliesByQuestionnaire(Questionnaire $questionnaire, Participant $participant, ContributorInterface $contributorTarget): void
    {
        $participantReplies = $this->replyRepository->findBy(criteria: ['questionnaire' => $questionnaire, 'participant' => $participant]);

        $targetKey = $contributorTarget instanceof User ? 'author' : 'participant';
        $targetReplies = $this->replyRepository->findBy(criteria: ['questionnaire' => $questionnaire, $targetKey => $contributorTarget, 'completionStatus' => ContributionCompletionStatus::COMPLETED]);

        $canAddMoreReplies = $questionnaire->isMultipleRepliesAllowed() || 0 === \count(value: $targetReplies);

        if (!$canAddMoreReplies) {
            return;
        }

        foreach ($participantReplies as $reply) {
            $this->reconcileContributor(contribution: $reply, contributorTarget: $contributorTarget);
        }
    }
}
