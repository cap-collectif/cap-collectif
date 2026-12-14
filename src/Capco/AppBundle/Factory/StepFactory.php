<?php

declare(strict_types=1);

namespace Capco\AppBundle\Factory;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\DebateType;
use Capco\AppBundle\Enum\SelectionStepSubTypes;
use Capco\AppBundle\Enum\StatusColor;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Contracts\Translation\TranslatorInterface;

class StepFactory
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly string $locale
    ) {}

    public function createCollectStep(): CollectStep
    {
        return (new CollectStep())
            ->setLabel(label: $this->trans(id: 'step.collect.default.title'))
            ->setTitle(title: $this->trans(id: 'step.collect.default.title'))
            ->setBody(body: $this->trans(id: 'submit.your.proposal'))
            ->setStartAt(startAt: new \DateTime(datetime: 'today midnight'))
            ->setEndAt(endAt: (new \DateTime(datetime: 'today 23:59:00'))->add(interval: new \DateInterval(duration: 'P1M')))
        ;
    }

    public function createConsultationStep(): ConsultationStep
    {
        $problemsOpinionType = (new OpinionType())
            ->setPosition(position: 1)
            ->setIsEnabled(isEnabled: false)
            ->setSourceable(sourceable: false)
            ->setVersionable(false)
            ->setTitle($this->trans(id: 'opinion_type.problems'))
            ->setColor(array_values(array: OpinionType::$colorsType)[0])
            ->setDefaultFilter('positions')
        ;

        $solutionOpinionType = (new OpinionType())
            ->setPosition(position: 2)
            ->setIsEnabled(isEnabled: true)
            ->setSourceable(sourceable: false)
            ->setVersionable(false)
            ->setTitle($this->trans(id: 'opinion_type.solutions'))
            ->setColor(array_values(array: OpinionType::$colorsType)[1])
            ->setDefaultFilter('positions')
        ;

        $consultation = (new Consultation())
            ->setTitle(title: $this->trans(id: 'consultation.default.title'))
            ->addOpinionType(opinionType: $problemsOpinionType)
            ->addOpinionType(opinionType: $solutionOpinionType)
        ;

        return (new ConsultationStep())
            ->setLabel(label: $this->trans(id: 'step.types.consultation'))
            ->setTitle(title: $this->trans(id: 'step.consultation.default.title'))
            ->setBody(body: $this->trans(id: 'step.consultation.default.description'))
            ->setStartAt(startAt: new \DateTime(datetime: 'today midnight'))
            ->setEndAt(endAt: (new \DateTime(datetime: 'today 23:59:00'))->add(interval: new \DateInterval(duration: 'P3M')))
            ->setTimeless(false)
            ->addConsultation($consultation)
        ;
    }

    public function createDebateStep(): DebateStep
    {
        $debate = (new Debate());

        return (new DebateStep(debate: $debate))
            ->setLabel(label: $this->trans(id: 'step.types.debate'))
            ->setTitle(title: $this->trans(id: 'step.debate.default.title'))
            ->setDebateType(DebateType::WYSIWYG)
            ->setIsEnabled(true)
            ->setTimeless(true)
            ->setIsAnonymousParticipationAllowed(true)
        ;
    }

    public function createOtherStep(): OtherStep
    {
        return (new OtherStep())
            ->setTimeless(timeless: true)
            ->setTitle(title: $this->trans(id: 'custom-step'))
            ->setLabel(label: $this->trans(id: 'custom-step'))
        ;
    }

    public function createQuestionnaireStep(): QuestionnaireStep
    {
        $question = (new SimpleQuestion())
            ->setTitle(title: $this->trans(id: 'question.default.title'))
            ->setType(type: SimpleQuestion::QUESTION_TYPE_MULTILINE_TEXT)
        ;

        $qaq = (new QuestionnaireAbstractQuestion())
            ->setQuestion(question: $question)
            ->setPosition(position: 1)
        ;

        $questionnaire = (new Questionnaire())
            ->setTitle(title: $this->trans(id: 'questionnaire.default.title'))
            ->addQuestion(question: $qaq)
        ;

        return (new QuestionnaireStep())
            ->setLabel(label: $this->trans(id: 'step.types.questionnaire'))
            ->setTitle(title: $this->trans(id: 'step.questionnaire.default.title'))
            ->setIsEnabled(isEnabled: true)
            ->setStartAt(startAt: new \DateTime(datetime: 'today midnight'))
            ->setEndAt(endAt: (new \DateTime(datetime: 'today 23:59:00'))->add(interval: new \DateInterval(duration: 'P1M')))
            ->setQuestionnaire($questionnaire)
        ;
    }

    public function createVoteAndSelectionStep(): SelectionStep
    {
        return (new SelectionStep())
            ->setTitle(title: $this->trans(id: 'step.vote_and_selection.default.title'))
            ->setLabel(label: $this->trans(id: 'step.vote_and_selection.default.label'))
            ->setBody(body: $this->trans(id: 'step.vote_and_selection.default.description'))
            ->setStartAt(startAt: new \DateTime(datetime: 'today midnight'))
            ->setEndAt(endAt: (new \DateTime(datetime: 'today 23:59:00'))->add(interval: new \DateInterval(duration: 'P1M')))
            ->setStatuses(value: new ArrayCollection(elements: [
                $this->createStatus(name: 'put-to-the-vote', color: StatusColor::INFO, position: 1),
            ]))
            ->setDefaultSort('random')
            ->setVoteType(1)
            ->setVotesLimit(3)
            ->setSubType(SelectionStepSubTypes::VOTE)
        ;
    }

    public function createAnalysisStep(): SelectionStep
    {
        $defaultStatus = $this->createStatus(name: 'under-analysis', color: StatusColor::WARNING, position: 1);

        return (new SelectionStep())
            ->setTitle(title: $this->trans(id: 'step.analysis.default.title'))
            ->setLabel(label: $this->trans(id: 'step.analysis.default.label'))
            ->setBody(body: $this->trans(id: 'step.analysis.default.description'))
            ->setStartAt(startAt: new \DateTime(datetime: 'today midnight'))
            ->setEndAt(endAt: (new \DateTime(datetime: 'today 23:59:00'))->add(interval: new \DateInterval(duration: 'P3M')))
            ->setStatuses(value: new ArrayCollection(elements: [
                $defaultStatus,
                $this->createStatus(name: 'put-to-the-vote', color: StatusColor::SUCCESS, position: 2),
                $this->createStatus(name: 'not-achievable', color: StatusColor::DANGER, position: 3),
                $this->createStatus(name: 'out-of-scope', color: StatusColor::DANGER, position: 4),
                $this->createStatus(name: 'already-planned', color: StatusColor::DANGER, position: 5),
                $this->createStatus(name: 'merged', color: StatusColor::INFO, position: 6),
            ]))
            ->setDefaultStatus($defaultStatus)
            ->setAllowAuthorsToAddNews(false)
            ->setDefaultSort('random')
            ->setVoteType(0)
            ->setSubType(SelectionStepSubTypes::ANALYSIS)
        ;
    }

    public function createResultStep(): SelectionStep
    {
        return (new SelectionStep())
            ->setTitle(title: $this->trans(id: 'step.result.default.title'))
            ->setLabel(label: $this->trans(id: 'step.result.default.label'))
            ->setBody(body: $this->trans(id: 'step.result.default.description'))
            ->setStartAt(startAt: new \DateTime(datetime: 'today midnight'))
            ->setEndAt(endAt: (new \DateTime(datetime: 'today 23:59:00'))->add(interval: new \DateInterval(duration: 'P1M')))
            ->setStatuses(value: new ArrayCollection(elements: [
                $this->createStatus(name: 'completed-project', color: StatusColor::SUCCESS, position: 1),
                // Censé être du orange ici pour ce status mais l'enum se base sur des nom de class bootstrap
                $this->createStatus(name: 'project-in-progress', color: StatusColor::WARNING, position: 2),
                $this->createStatus(name: 'project-under-study', color: StatusColor::WARNING, position: 3),
                $this->createStatus(name: 'award-winning-project', color: StatusColor::INFO, position: 4),
            ]))
            ->setDefaultSort('random')
            ->setVoteType(0)
            ->setSubType(SelectionStepSubTypes::RESULT)
        ;
    }

    public function createSelectionStep(): SelectionStep
    {
        return (new SelectionStep())
            ->setTitle(title: '')
        ;
    }

    private function createStatus(string $name, string $color, int $position): Status
    {
        return (new Status())
            ->setName(name: $this->trans(id: $name))
            ->setColor(color: $color)
            ->setPosition(position: $position)
        ;
    }

    private function trans(string $id): string
    {
        return $this->translator->trans(id: $id, parameters: [], domain: 'CapcoAppBundle', locale: $this->locale);
    }
}
