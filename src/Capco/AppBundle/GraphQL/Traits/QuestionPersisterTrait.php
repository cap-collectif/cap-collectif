<?php

namespace Capco\AppBundle\GraphQL\Traits;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\Repository\MultipleChoiceQuestionRepository;
use Capco\AppBundle\Validator\Constraints\CheckColor;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Form\FormInterface;

trait QuestionPersisterTrait
{
    //  Handle the update of the questions and some painful issues :
    //   - Positionning
    //   - Deleting/Updating QuestionChoice
    public function handleQuestions(
        FormInterface $form,
        $entity,
        array $arguments,
        string $type
    ): void {
        $questionsOrderedByBase = $form
            ->getData()
            ->getRealQuestions()
            ->toArray()
        ;

        $questionsOrderedByIdInDb = [];
        foreach ($questionsOrderedByBase as $question) {
            $questionsOrderedByIdInDb[] = $question->getId();
        }

        // we stock the order sent to apply it after
        $questionsOrderedById = [];
        // We need an array of questions ids from arguments
        $argumentsQuestionsId = [];

        foreach ($arguments['questions'] as $key => &$dataQuestion) {
            // we create a unique identifier for the question because new questions didn't have id
            $temporaryId = $dataQuestion['question']['temporaryId'] ?? uniqid(prefix: '', more_entropy: false);
            $dataQuestion['question']['temporaryId'] = $temporaryId;
            $questionsOrderedById[] = $temporaryId;

            // we are updating a question
            if (isset($dataQuestion['question']['id'])) {
                // decode GraphQL id to id
                $dataQuestion['question']['id'] = GlobalId::fromGlobalId(
                    globalId: $dataQuestion['question']['id']
                )['id'];
                $dataQuestionId = $dataQuestion['question']['id'];
                $argumentsQuestionsId[] = $dataQuestionId;

                $abstractQuestion = $this->abstractQuestionRepo->find(id: $dataQuestionId);

                // If it's not a multiple choice question
                if (!$abstractQuestion instanceof MultipleChoiceQuestion) {
                    continue;
                }

                // Translate ids to GlobalId
                $dataQuestionChoicesIds = [];
                foreach ($dataQuestion['question']['choices'] as $key => &$dataQuestionChoice) {
                    if (isset($dataQuestionChoice['id'])) {
                        $dataQuestionChoicesIds[] = GlobalId::fromGlobalId(
                            globalId: $dataQuestionChoice['id']
                        )['id'];
                    }
                }

                // Mark as deleted every removed choice
                foreach ($abstractQuestion->getChoices() as $position => &$questionChoice) {
                    if (!\in_array(needle: $questionChoice->getId(), haystack: $dataQuestionChoicesIds, strict: false)) {
                        $deletedChoice = [
                            'id' => GlobalId::toGlobalId(
                                type: 'QuestionChoice',
                                id: $questionChoice->getId()
                            ),
                            'deleteMe' => true,
                        ];
                        array_splice(array: $dataQuestion['question']['choices'], offset: $position, length: 0, replacement: [
                            $deletedChoice,
                        ]);
                    }
                }
            }
        }

        // we must reorder arguments datas to match database order (used in the symfony form)
        usort(array: $arguments['questions'], callback: static function ($a, $b) use ($questionsOrderedByIdInDb) {
            if (isset($a['question']['id'], $b['question']['id'])) {
                return array_search(needle: $a['question']['id'], haystack: $questionsOrderedByIdInDb, strict: false)
                    <=> array_search(needle: $b['question']['id'], haystack: $questionsOrderedByIdInDb, strict: false);
            }

            // @todo respect the user order, for now we just put new items at the end
            return isset($a['question']['id']) ? -1 : 1;
        });

        foreach ($entity->getQuestions() as $position => $questionnaireQuestion) {
            // Handle questions deletions
            /** @var AbstractQuestion $realQuestion */
            $realQuestion = $questionnaireQuestion->getQuestion();
            if (!\in_array(needle: $realQuestion->getId(), haystack: $argumentsQuestionsId, strict: false)) {
                // Put the title to null to be delete from delete_empty CollectionType field
                $deletedQuestion = [
                    'question' => [
                        'id' => $realQuestion->getId(),
                        'type' => $realQuestion->getType(),
                        'title' => null,
                    ],
                ];
                // Inject back the deleted question into the arguments question array
                array_splice(array: $arguments['questions'], offset: $position, length: 0, replacement: [$deletedQuestion]);
            }

            $questions = [];

            foreach ($arguments['questions'] as $key2 => $question2) {
                $questions[$key2] = $question2['question'];
            }

            $realArgumentQuestion = array_reduce(array: $questions, callback: static function (
                ?array $acc,
                array $question
            ) use ($realQuestion) {
                if (isset($question['id']) && ((int) $question['id']) === $realQuestion->getId()) {
                    $acc = $question;
                }

                return $acc;
            });

            // Handle Question's logic jumps deletions
            if (isset($realArgumentQuestion['jumps'])) {
                $argumentsJumpsIds = [];

                foreach ($realArgumentQuestion['jumps'] as $key2 => $jump2) {
                    $argumentsJumpsIds[$key2] = $jump2['id'] ?? null;
                }
                foreach ($realQuestion->getJumps() as $jumpPosition => $jump) {
                    // Handle jump deletion when a user delete a logic jump, and the conditions are handled automatically by
                    // doctrine by using the cascade remove and orphanRemoval=true
                    if (false === \in_array(needle: $jump->getId(), haystack: $argumentsJumpsIds, strict: true)) {
                        $deletedJump = [
                            'id' => $jump->getId(),
                            'origin' => null,
                            'destination' => null,
                        ];

                        // Inject back the deleted question's logic jump into the arguments question jumps array
                        array_splice(
                            array: $arguments['questions'][$position]['question']['jumps'],
                            offset: $jumpPosition,
                            length: 0,
                            replacement: [$deletedJump]
                        );
                    } elseif (isset($realArgumentQuestion['jumps'][$jumpPosition]['conditions'])) {
                        // Otherwise, we want to remove a condition in a logic jump
                        $argumentsJumpConditionsIds = [];

                        foreach ($realArgumentQuestion['jumps'][$jumpPosition]['conditions'] as $key2 => $condition2) {
                            $argumentsJumpConditionsIds[$key2] = $condition2['id'] ?? null;
                        }
                        foreach ($jump->getConditions() as $conditionPosition => $condition) {
                            if (
                                false
                                === \in_array(needle: $condition->getId(), haystack: $argumentsJumpConditionsIds, strict: true)
                            ) {
                                $deletedJumpCondition = [
                                    'id' => $condition->getId(),
                                    'operator' => null,
                                ];
                                // Inject back the deleted question's logic jump into the arguments question jumps array
                                array_splice(
                                    array: $arguments['questions'][$position]['question']['jumps'][
                                        $jumpPosition
                                    ]['conditions'],
                                    offset: $conditionPosition,
                                    length: 0,
                                    replacement: [$deletedJumpCondition]
                                );
                            }
                        }
                    }
                }
                // And we set manually question jumps position to keep the same order between the front-end and the back-end
                $positionedJumps = [];
                foreach ($arguments['questions'][$position]['question']['jumps'] as $jumpIndex => $positionedJump) {
                    $positionedJump['position'] = $jumpIndex + 1;
                    // We do the same things for a jump conditions list
                    if (isset($positionedJump['conditions'])) {
                        $positionedConditions = [];
                        foreach ($positionedJump['conditions'] as $conditionIndex => $positionedCondition) {
                            $positionedCondition['position'] = $conditionIndex + 1;
                            if (isset($positionedCondition['value'])) {
                                $positionedCondition['value'] = GlobalId::fromGlobalId(globalId: $positionedCondition['value'])['id'];
                            }
                            $positionedConditions[] = $positionedCondition;
                        }
                        $positionedJump['conditions'] = $positionedConditions;
                    }
                    $positionedJumps[] = $positionedJump;
                }
                $arguments['questions'][$position]['question']['jumps'] = $positionedJumps;
            }
        }

        try {
            $transform = static function (array $question) {
                if (isset($question['question']['choices'])) {
                    // delete duplicate choices
                    $question['question']['choices'] = \is_array(value: $question['question']['choices'])
                        ? array_unique(array: $question['question']['choices'], flags: \SORT_REGULAR)
                        : $question['question']['choices'];
                    foreach ($question['question']['choices'] as &$choice) {
                        // We need to check if the choice id is null in which case we cannot retrieve from a global Id
                        // If we use a global id for the Question Entity we will need to fix this part of code
                        if (
                            isset($choice['id'])
                            && '' !== $choice['id']
                            && (int) $question['question']['id'] !== $choice['id']
                        ) {
                            $choice['id'] = GlobalId::fromGlobalId(globalId: $choice['id'])['id'];
                        }
                    }
                }

                return $question;
            };

            $mappedValues = [];

            foreach ($arguments['questions'] as $key2 => $question2) {
                $mappedValues[$key2] = $transform(question: $question2);
            }

            $arguments['questions'] = $mappedValues;

            $form->submit(submittedData: $arguments, clearMissing: false);
        } catch (\RuntimeException $exception) {
            $this->logger->error(
                message: __METHOD__
                    . ' : '
                    . $exception->getMessage()
                    . var_export(value: $form->getExtraData(), return: true)
            );
        }

        /** @var Questionnaire $entity */
        $qaq = $entity->getQuestions();

        // We make sure a question position by questionnaire is unique
        if ('questionnaire' === $type) {
            $delta
                = $this->questionRepo->getCurrentMaxPositionForQuestionnaire(id: $entity->getId()) + 1;
        } elseif ('proposal' === $type) {
            $delta
                = $this->questionRepo->getCurrentMaxPositionForProposalForm(id: $entity->getId()) + 1;
        } else {
            $delta
                = $this->questionRepo->getCurrentMaxPositionForRegistrationForm(id: $entity->getId()) + 1;
        }

        $this->persistQuestions(
            questionnaireAbstractQuestions: $qaq,
            em: $this->em,
            delta: $delta,
            questionsOrdered: $questionsOrderedById,
            argumentsQuestions: $arguments['questions']
        );
    }

    /**
     * @param Collection<int, QuestionnaireAbstractQuestion> $questionnaireAbstractQuestions
     */
    public function persistQuestions(
        Collection $questionnaireAbstractQuestions,
        EntityManagerInterface $em,
        int $delta,
        ?array $questionsOrdered,
        array $argumentsQuestions
    ): void {
        foreach ($questionnaireAbstractQuestions as $index => $abstractQuestion) {
            /** @var AbstractQuestion $abstractQuestion * */
            $question = $abstractQuestion->getQuestion();

            if (!empty($questionsOrdered)) {
                $newPosition = 0;
                // we use the temporary id to update the questions position
                foreach ($questionsOrdered as $key => $questionOrdered) {
                    if ($questionOrdered === $question->temporaryId) {
                        $newPosition = $key;
                    }
                }
                $abstractQuestion->setPosition($newPosition + $delta);
            } else {
                // no question existing in DB so we just have to set index value
                $abstractQuestion->setPosition($index);
            }

            if (!$question->getId()) {
                $em->persist($question);
            }
            if ($question instanceof MultipleChoiceQuestion) {
                $this->persistQuestionMultiChoice(question: $question, em: $em, argumentsQuestions: $argumentsQuestions, index: $index);
            }

            $em->persist($abstractQuestion);
        }
    }

    private function persistQuestionMultiChoice(
        MultipleChoiceQuestion $question,
        EntityManagerInterface $em,
        array $argumentsQuestions,
        int $index
    ) {
        $choicesData = $argumentsQuestions[$index]['question']['choices'];
        $choices = $question->getChoices();
        if (!isset($argumentsQuestions[$index]['question']['validationRule'])) {
            $question->setValidationRule(validationRule: null);
        }

        if (\is_array(value: $choicesData)) {
            foreach ($choicesData as $choiceData) {
                $choice = null;
                if (isset($choiceData['id'])) {
                    // Do not use `array_filter` because we are dealing with HUGE data
                    // and we want to stop right after the element is found.
                    foreach ($choices as $currentChoice) {
                        if ($currentChoice->getId() === $choiceData['id']) {
                            $choice = $currentChoice;

                            break;
                        }
                    }
                    if (!$choice) {
                        throw new \RuntimeException(message: 'Choice not found, this should never happen.', code: 1);
                    }
                    if (isset($choiceData['deleteMe'])) {
                        $question->removeChoice(questionChoice: $choice);

                        continue;
                    }
                } else {
                    $choice = new QuestionChoice();
                    $choice->setTemporaryId(temporaryId: $choiceData['temporaryId'] ?? null);
                    $question->addChoice(questionChoice: $choice);
                }
                $choice->setTitle($choiceData['title']);
                $choice->setDescriptionUsingJoditWysiwyg($choiceData['descriptionUsingJoditWysiwyg'] ?? false);
                if (isset($choiceData['description'])) {
                    $choice->setDescription($choiceData['description']);
                }

                if (isset($choiceData['color'])) {
                    $violations = $this->colorValidator->validate(
                        value: $choiceData['color'],
                        constraints: new CheckColor()
                    );
                    if (0 !== \count(value: $violations)) {
                        throw GraphQLException::fromString(message: $violations[0]->getMessage());
                    }
                    $choice->setColor($choiceData['color']);
                }
                if (isset($choiceData['image'])) {
                    $image = null;
                    if (null !== $choiceData['image']) {
                        $image = $em->getRepository(Media::class)->find(id: $choiceData['image']);
                    }
                    $choice->setImage($image);
                }
            }
        }
        foreach ($question->getChoices() as $key => $questionChoice) {
            $questionChoice->setQuestion($question);
            $questionChoice->setPosition($key);
            $em->persist($questionChoice);
        }
    }

    private function getQuestionChoicesValues(string $questionnableId): array
    {
        /** @var MultipleChoiceQuestionRepository $choiceRepo */
        $choiceRepo = $this->choiceQuestionRepository;
        $updatedMultipleChoiceQuestions = $choiceRepo->findMultipleChoiceQuestionsByQuestionable(
            questionnableId: $questionnableId
        );
        $choices = [];

        /** @var MultipleChoiceQuestion $question */
        foreach ($updatedMultipleChoiceQuestions as $question) {
            foreach ($question->getChoices() as $choice) {
                $choices[] = $choice->getId();
            }
        }

        return $choices;
    }

    private function indexQuestionChoicesValues(array $questionChoices): void
    {
        foreach ($questionChoices as $choice) {
            $this->indexer->index(entityFQN: QuestionChoice::class, identifier: $choice);
        }

        $this->indexer->finishBulk();
    }
}
