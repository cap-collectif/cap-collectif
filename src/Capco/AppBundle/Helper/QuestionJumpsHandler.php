<?php

namespace Capco\AppBundle\Helper;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\QuestionsInterface;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Form\ProposalFormUpdateType;
use Capco\AppBundle\Form\QuestionnaireConfigurationUpdateType;
use Capco\AppBundle\GraphQL\Traits\QuestionPersisterTrait;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\MultipleChoiceQuestionRepository;
use Capco\AppBundle\Repository\QuestionChoiceRepository;
use Capco\AppBundle\Repository\QuestionnaireAbstractQuestionRepository;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class QuestionJumpsHandler
{
    use QuestionPersisterTrait;

    private readonly EntityManagerInterface $em;
    // @phpstan-ignore property.onlyWritten (read by QuestionPersisterTrait)
    private readonly AbstractQuestionRepository $abstractQuestionRepo;
    // @phpstan-ignore property.onlyWritten (read by QuestionPersisterTrait)
    private readonly QuestionnaireAbstractQuestionRepository $questionRepo;
    // @phpstan-ignore property.onlyWritten (read by QuestionPersisterTrait)
    private readonly LoggerInterface $logger;
    // @phpstan-ignore property.onlyWritten (read by QuestionPersisterTrait)
    private readonly ValidatorInterface $colorValidator;
    // @phpstan-ignore property.onlyWritten (read by QuestionPersisterTrait)
    private readonly MultipleChoiceQuestionRepository $choiceQuestionRepository;
    // @phpstan-ignore property.onlyWritten (read by QuestionPersisterTrait)
    private readonly Indexer $indexer;

    public function __construct(
        private readonly QuestionChoiceRepository $questionChoiceRepository,
        private readonly AbstractQuestionRepository $questionRepository,
        private readonly FormFactoryInterface $formFactory,
        EntityManagerInterface $em,
        AbstractQuestionRepository $abstractQuestionRepo,
        QuestionnaireAbstractQuestionRepository $questionRepo,
        LoggerInterface $logger,
        ValidatorInterface $colorValidator,
        MultipleChoiceQuestionRepository $choiceQuestionRepository,
        Indexer $indexer
    ) {
        $this->em = $em;
        $this->abstractQuestionRepo = $abstractQuestionRepo;
        $this->questionRepo = $questionRepo;
        $this->logger = $logger;
        $this->colorValidator = $colorValidator;
        $this->choiceQuestionRepository = $choiceQuestionRepository;
        $this->indexer = $indexer;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function saveJumps(array $arguments, QuestionsInterface $entity): void
    {
        ['formType' => $formType, 'type' => $type] = $this->getEntityConfig(entity: $entity, arguments: $arguments);

        $questions = $arguments['questions'] ?? null;

        if (!$questions) {
            return;
        }

        if (!$this->hasJumps(questions: $questions) && !$this->entityHasJumps(entity: $entity)) {
            return;
        }

        $this->parseTemporaryId(questions: $arguments['questions']);

        $this->em->refresh($entity);

        $form = $this->formFactory->create(type: $formType, data: $entity);

        $this->handleQuestions(form: $form, entity: $entity, arguments: $arguments, type: $type);

        // we need to reset temporaryId, so we can reuse the same questions in proposal form and questionnaire steps model
        foreach ($entity->getQuestions() as $qaq) {
            $question = $qaq->getQuestion();
            $question->setTemporaryId(temporaryId: null);
            if ($question instanceof MultipleChoiceQuestion) {
                foreach ($question->getChoices() as $choice) {
                    $choice->setTemporaryId(null);
                }
            }
        }

        $this->em->flush();
    }

    public function unsetJumps(array &$questionnaire): void
    {
        if (empty($questionnaire['questions'])) {
            return;
        }

        foreach ($questionnaire['questions'] as &$questionData) {
            if (!\array_key_exists(key: 'question', array: $questionData)) {
                continue;
            }
            unset($questionData['question']['alwaysJumpDestinationQuestion'], $questionData['question']['jumps']);
        }
    }

    /**
     * @param array<mixed> $questions
     */
    private function hasJumps(array $questions): bool
    {
        foreach ($questions as &$questionData) {
            if ($questionData['question']['alwaysJumpDestinationQuestion'] ?? null) {
                return true;
            }

            if ($questionData['question']['jumps'] ?? null) {
                return true;
            }
        }

        return false;
    }

    private function entityHasJumps(QuestionsInterface $entity): bool
    {
        foreach ($entity->getQuestions() as $qaq) {
            $question = $qaq->getQuestion();
            if (!$question->getJumps()->isEmpty() || $question->hasAlwaysJumpDestinationQuestion()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, string> $arguments
     *
     * @return string[]
     */
    private function getEntityConfig(QuestionsInterface $entity, array &$arguments): array
    {
        $isQuestionnaire = true === $entity instanceof Questionnaire;
        $isProposalForm = true === $entity instanceof ProposalForm;

        if (!$isQuestionnaire && !$isProposalForm) {
            throw new UserError(message: 'Given entity should be either of type Questionnaire or ProposalForm');
        }

        $formType = $isQuestionnaire ? QuestionnaireConfigurationUpdateType::class : ProposalFormUpdateType::class;
        $type = $isQuestionnaire ? 'questionnaire' : 'proposal';

        if ($isQuestionnaire && $arguments['questionnaireId']) {
            unset($arguments['questionnaireId']);
        } else {
            unset($arguments['proposalFormId']);
        }

        return ['formType' => $formType, 'type' => $type];
    }

    private function parseTemporaryId(array &$questions): void
    {
        foreach ($questions as &$questionData) {
            $questionTempId = $questionData['question']['temporaryId'] ?? null;
            $questionId = $questionData['question']['id'] ?? null;

            if ($questionTempId && !$questionId) {
                $questionData['question']['id'] = $this->getQuestionGlobalId(questionId: $questionTempId);
            }

            if ($questionData['question']['choices'] ?? null) {
                foreach ($questionData['question']['choices'] as &$choice) {
                    $tempId = $choice['temporaryId'] ?? null;
                    if ($tempId) {
                        $choice['id'] = $this->getQuestionChoiceGlobalId(questionChoiceId: $tempId);
                        unset($choice['temporaryId']);
                    }
                }
            }

            $alwaysJumpDestinationQuestion = $questionData['question']['alwaysJumpDestinationQuestion'] ?? null;
            if ($alwaysJumpDestinationQuestion) {
                $questionData['question']['alwaysJumpDestinationQuestion'] = $this->getQuestionGlobalId(questionId: $alwaysJumpDestinationQuestion);
            }

            $jumps = $questionData['question']['jumps'] ?? null;
            if ($jumps) {
                foreach ($questionData['question']['jumps'] as &$jump) {
                    $origin = $jump['origin'];
                    if ($origin) {
                        $jump['origin'] = $this->getQuestionGlobalId(questionId: $origin);
                    }
                    $destination = $jump['destination'];
                    if ($destination) {
                        $jump['destination'] = $this->getQuestionGlobalId(questionId: $destination);
                    }
                    foreach ($jump['conditions'] as &$condition) {
                        $conditionQuestion = $condition['question'];
                        if ($conditionQuestion) {
                            $condition['question'] = $this->getQuestionGlobalId(questionId: $conditionQuestion);
                        }
                        $value = $condition['value'];
                        if ($value) {
                            $condition['value'] = $this->getQuestionChoiceGlobalId(questionChoiceId: $value);
                        }
                    }
                }
            }
        }
    }

    private function getQuestionChoiceGlobalId(string $questionChoiceId): string
    {
        $isGlobalId = (bool) GlobalId::fromGlobalId(globalId: $questionChoiceId)['type'];

        if ($isGlobalId) {
            return $questionChoiceId;
        }

        $questionChoice = $this->questionChoiceRepository->findOneBy(criteria: ['temporaryId' => $questionChoiceId]);

        if (!$questionChoice instanceof QuestionChoice) {
            throw new \Exception(message: "question choice with id : {$questionChoiceId} was not found");
        }

        return GlobalId::toGlobalId(type: 'QuestionChoice', id: $questionChoice->getId());
    }

    private function getQuestionGlobalId(string $questionId): string
    {
        $isGlobalId = (bool) GlobalId::fromGlobalId(globalId: $questionId)['type'];

        if ($isGlobalId) {
            return $questionId;
        }

        $question = $this->questionRepository->findOneBy(criteria: ['temporaryId' => $questionId]);

        if (!$question instanceof AbstractQuestion) {
            throw new \Exception(message: "question with id : {$questionId} was not found");
        }

        return GlobalId::toGlobalId(type: 'Question', id: $question->getId());
    }
}
