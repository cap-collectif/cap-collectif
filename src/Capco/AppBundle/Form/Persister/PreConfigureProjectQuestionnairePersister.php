<?php

namespace Capco\AppBundle\Form\Persister;

use Capco\AppBundle\Entity\LogicJump;
use Capco\AppBundle\Entity\MultipleChoiceQuestionLogicJumpCondition;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\GraphQL\Mutation\CreateQuestionnaireMutation;
use Capco\AppBundle\GraphQL\Mutation\UpdateQuestionnaireConfigurationMutation;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\QuestionChoiceRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class PreConfigureProjectQuestionnairePersister
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly QuestionChoiceRepository $questionChoiceRepository,
        private readonly AbstractQuestionRepository $abstractQuestionRepository,
        private readonly CreateQuestionnaireMutation $createQuestionnaireMutation,
        private readonly UpdateQuestionnaireConfigurationMutation $updateQuestionnaireConfigurationMutation
    ) {}

    public function addQuestionnaire(
        array $questionnairesInput,
        string $ownerId,
        User $viewer,
        bool $toLogUserAction = true
    ): array {
        if (empty($questionnairesInput)) {
            return [];
        }

        $questionnaireTitleToIdMap = [];

        foreach ($questionnairesInput as $questionnaireInput) {
            ['questionnaire' => $questionnaire] = $this->createQuestionnaireMutation->__invoke(
                input: new Argument(rawArguments: [
                    'input' => [
                        'title' => $questionnaireInput['title'],
                        'owner' => $ownerId,
                    ],
                ]),
                viewer: $viewer,
                toLogUserAction: $toLogUserAction
            );

            $questionsWithJumps = $this->getQuestionsWithJumps(questionnaireInput: $questionnaireInput);

            /** * @var Questionnaire $updatedQuestionnaire */
            ['questionnaire' => $updatedQuestionnaire] = $this->updateQuestionnaireConfigurationMutation->__invoke(
                input: new Argument(rawArguments: [
                    'input' => [
                        'questionnaireId' => GlobalId::toGlobalId(
                            type: 'Questionnaire',
                            id: $questionnaire->getId()
                        ),
                        'questions' => $questionnaireInput['questions'],
                        'description' => $questionnaireInput['description'],
                    ],
                ]),
                viewer: $viewer,
                toLogUserAction: true
            );

            $this->addJumpsToQuestionnaire(questionnaire: $updatedQuestionnaire, questionsWithJumps: $questionsWithJumps);

            $questionnaireTitleToIdMap[$questionnaireInput['title']] = $questionnaire->getId();
        }

        return $questionnaireTitleToIdMap;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getQuestionsWithJumps(array &$questionnaireInput): array
    {
        $questionsWithJumps = [];
        foreach ($questionnaireInput['questions'] as &$question) {
            $questionsWithJumps[] = [
                'title' => $question['question']['title'],
                'alwaysJumpDestinationQuestion' => $question['question']['alwaysJumpDestinationQuestion'],
                'jumps' => $question['question']['jumps'],
            ];
            $question['question']['alwaysJumpDestinationQuestion'] = null;
            $question['question']['jumps'] = [];
        }

        return $questionsWithJumps;
    }

    private function addJumpsToQuestionnaire(
        Questionnaire $questionnaire,
        array $questionsWithJumps
    ): void {
        if (empty($questionsWithJumps)) {
            return;
        }

        foreach ($questionsWithJumps as $questionsWithJump) {
            $title = $questionsWithJump['title'];

            /** * @var MultipleChoiceQuestion $question */
            $question = $this->abstractQuestionRepository->findOneByQuestionnaireAndTitle(
                questionnaire: $questionnaire,
                questionTitle: $title
            );

            $alwaysJumpDestinationQuestionString
                = $questionsWithJump['alwaysJumpDestinationQuestion'];
            if ($alwaysJumpDestinationQuestionString) {
                $alwaysJumpDestinationQuestion = $this->abstractQuestionRepository->findOneByQuestionnaireAndTitle(
                    questionnaire: $questionnaire,
                    questionTitle: $alwaysJumpDestinationQuestionString
                );
                $question->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $alwaysJumpDestinationQuestion);
            }

            $jumpsArray = $questionsWithJump['jumps'];
            if (empty($jumpsArray)) {
                continue;
            }

            foreach ($jumpsArray as $jumpArrayIndex => $jumpArray) {
                $jump = new LogicJump();
                $jump->setPosition(position: $jumpArrayIndex);
                $this->addJumpConditions(
                    conditions: $jumpArray['conditions'],
                    question: $question,
                    questionnaire: $questionnaire,
                    jump: $jump
                );
                $this->addOrigin(questionnaire: $questionnaire, originTitle: $jumpArray['origin'], jump: $jump);
                $this->addDestination(questionnaire: $questionnaire, destinationTitle: $jumpArray['destination'], jump: $jump);
                $question->addJump(jump: $jump);
                $this->em->persist($jump);
            }
        }
        $this->em->flush();
    }

    private function addJumpConditions(
        array $conditions,
        MultipleChoiceQuestion $question,
        Questionnaire $questionnaire,
        LogicJump $jump
    ): void {
        foreach ($conditions as $conditionIndex => $condition) {
            $choiceValue = $this->questionChoiceRepository->findOneByQuestionAndTitle(
                question: $question,
                title: $condition['value']
            );
            $operator = $condition['operator'];
            $jumpQuestion = $this->abstractQuestionRepository->findOneByQuestionnaireAndTitle(
                questionnaire: $questionnaire,
                questionTitle: $condition['question']
            );
            $logicJumpCondition = (new MultipleChoiceQuestionLogicJumpCondition())
                ->setValue(value: $choiceValue)
                ->setOperator(operator: $operator)
                ->setQuestion(question: $jumpQuestion)
                ->setPosition(position: $conditionIndex)
                ->setJump(jump: $jump)
            ;
            $this->em->persist($logicJumpCondition);
        }
    }

    private function addDestination(
        Questionnaire $questionnaire,
        string $destinationTitle,
        LogicJump $jump
    ): void {
        $destination = $this->abstractQuestionRepository->findOneByQuestionnaireAndTitle(
            questionnaire: $questionnaire,
            questionTitle: $destinationTitle
        );
        $jump->setDestination(destination: $destination);
    }

    private function addOrigin(
        Questionnaire $questionnaire,
        string $originTitle,
        LogicJump $jump
    ): void {
        $origin = $this->abstractQuestionRepository->findOneByQuestionnaireAndTitle(
            questionnaire: $questionnaire,
            questionTitle: $originTitle
        );
        $jump->setOrigin(origin: $origin);
    }
}
