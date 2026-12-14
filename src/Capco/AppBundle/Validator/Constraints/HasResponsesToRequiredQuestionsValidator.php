<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\AppBundle\Entity\AbstractLogicJumpCondition;
use Capco\AppBundle\Entity\LogicJump;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Enum\LogicJumpConditionOperator;
use Capco\AppBundle\Repository\RegistrationFormRepository;
use Doctrine\Common\Collections\Collection;
use Psr\Log\LoggerInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class HasResponsesToRequiredQuestionsValidator extends ConstraintValidator
{
    final public const LOG_PREFIX_FOUND_QUESTIONS_TO_VALIDATE = 'Validator found questions to validate: ';
    final public const LOGIC_JUMP_OPERATOR_NOT_SUPPORTED = 'Logic jump operator not implemented.';
    protected $formRepo;

    public function __construct(RegistrationFormRepository $formRepo, protected LoggerInterface $logger)
    {
        $this->formRepo = $formRepo;
    }

    public function validate($object, Constraint $constraint)
    {
        // We skip validation for drafts.
        if ($object instanceof Reply && $object->isDraft()) {
            return;
        }
        $questions = $this->getQuestions(constraint: $constraint, object: $object);
        $responses = $object->getResponsesArray();

        if (!$this->questionsHaveAtLeastOneLogicJump(questions: $questions)) {
            // We don't have any jump,
            // so we can run validation on every questions
            // easy peasy.
            return $this->validateQuestions(questionsToValidate: $questions, responses: $responses, constraint: $constraint);
        }

        // Here things are more complicated,
        // because of jumps we must guess which questions are
        // available for the user.
        $firstLogicJumpQuestion = $this->getFirstLogicJumpQuestion(questions: $questions);
        $questionsAvailableBeforeAnyLogicJump = $this->getQuestionsAvailableBeforeAnyLogicJump(
            questions: $questions,
            firstLogicJumpQuestion: $firstLogicJumpQuestion
        );

        // We get all the fulfilled questions ids (the questions that have met all the conditions)
        $fulfilledQuestions = [];
        foreach ($questions as $question) {
            $availableQuestionIds = [];
            foreach (array_merge($questionsAvailableBeforeAnyLogicJump, $fulfilledQuestions) as $key => $availableQuestion) {
                $availableQuestionIds[$key] = $availableQuestion->getId();
            }

            // Is the question available to the user ?
            if (\in_array(needle: $question->getId(), haystack: $availableQuestionIds)) {
                if ($this->isAnyJumpFulfilledForQuestion(question: $question, responses: $responses)) {
                    $fulfilledJump = null;
                    foreach ($question->getJumps() as $jump) {
                        if ($this->isJumpFulfilledForQuestion(jump: $jump, responses: $responses)) {
                            $fulfilledJump = $jump;

                            break;
                        }
                    }
                    if ($fulfilledJump) {
                        $fulfilledQuestions[] = $fulfilledJump->getDestination();
                    } else {
                        if ($question->hasAlwaysJumpDestinationQuestion()) {
                            $fulfilledQuestions[] = $question->getAlwaysJumpDestinationQuestion();
                        }
                    }
                }
            }
        }

        // Questions that must be validated
        $questionsToValidate = array_merge(
            $questionsAvailableBeforeAnyLogicJump,
            $fulfilledQuestions
        );
        $mappedQuestionsToValidate = [];

        foreach ($questionsToValidate as $key => $q2) {
            $mappedQuestionsToValidate[$key] = $q2->getId();
        }

        $this->logger->debug(
            message: self::LOG_PREFIX_FOUND_QUESTIONS_TO_VALIDATE
                . json_encode(
                    value: $mappedQuestionsToValidate
                )
        );

        return $this->validateQuestions(questionsToValidate: $questionsToValidate, responses: $responses, constraint: $constraint);
    }

    private function questionsHaveAtLeastOneLogicJump(iterable $questions): bool
    {
        foreach ($questions as $question) {
            if (\count(value: $question->getJumps()) > 0) {
                return true;
            }
        }

        return false;
    }

    private function getFirstLogicJumpQuestion(iterable $questions): AbstractQuestion
    {
        foreach ($questions as $question) {
            if (\count(value: $question->getJumps()) > 0) {
                return $question;
            }
        }

        throw new \RuntimeException(message: 'Should not be called if no logic jump.', code: 1);
    }

    private function getQuestionsAvailableBeforeAnyLogicJump(
        iterable $questions,
        AbstractQuestion $firstLogicJumpQuestion
    ): iterable {
        $mappedQuestions = [];

        foreach ($questions as $key => $q) {
            $mappedQuestions[$key] = $q->getId();
        }

        $indexOfFirstLogicJumpQuestion = array_search(
            needle: $firstLogicJumpQuestion->getId(),
            haystack: $mappedQuestions
        );

        return \array_slice(array: $questions, offset: 0, length: $indexOfFirstLogicJumpQuestion + 1);
    }

    private function isConditionFulfilled(
        AbstractQuestion $question,
        AbstractResponse $response,
        AbstractLogicJumpCondition $condition
    ): bool {
        /** @var QuestionChoice $value */
        $value = $condition->getValue();

        if (!$value) {
            return true;
        }

        return match ($condition->getOperator()) {
            LogicJumpConditionOperator::IS => match ($question->getType()) {
                AbstractQuestion::QUESTION_TYPE_SELECT => $value->getTitle() === $response->getValue(),
                AbstractQuestion::QUESTION_TYPE_RADIO, AbstractQuestion::QUESTION_TYPE_CHECKBOX, AbstractQuestion::QUESTION_TYPE_BUTTON, AbstractQuestion::QUESTION_TYPE_RANKING => \in_array(
                    needle: $value->getTitle(),
                    haystack: $response->getValue()['labels'] ?? [],
                    strict: true
                ),
                default => throw new \RuntimeException(message: self::LOGIC_JUMP_OPERATOR_NOT_SUPPORTED . ' ' . $question->getType() . ' is not supported for operator ' . $condition->getOperator()),
            },
            LogicJumpConditionOperator::IS_NOT => match ($question->getType()) {
                AbstractQuestion::QUESTION_TYPE_SELECT => $value->getTitle() != $response->getValue(),
                AbstractQuestion::QUESTION_TYPE_RADIO, AbstractQuestion::QUESTION_TYPE_CHECKBOX, AbstractQuestion::QUESTION_TYPE_BUTTON, AbstractQuestion::QUESTION_TYPE_RANKING => !\in_array(
                    needle: $value->getTitle(),
                    haystack: $response->getValue()['labels'],
                    strict: true
                ),
                default => throw new \RuntimeException(message: self::LOGIC_JUMP_OPERATOR_NOT_SUPPORTED . ' ' . $question->getType() . ' is not supported for operator ' . $condition->getOperator()),
            },
            default => throw new \RuntimeException(message: self::LOGIC_JUMP_OPERATOR_NOT_SUPPORTED . ' Unknown operator: ' . $condition->getOperator()),
        };
    }

    private function isJumpFulfilledForQuestion(LogicJump $jump, iterable $responses): bool
    {
        foreach ($jump->getConditions() as $condition) {
            $conditionQuestion = $condition->getQuestion();
            $responseOnConditionQuestion = $this->getResponseForQuestion(
                question: $conditionQuestion,
                responses: $responses
            );
            if (!$responseOnConditionQuestion) {
                return false;
            }

            if (
                !$this->isConditionFulfilled(
                    question: $conditionQuestion,
                    response: $responseOnConditionQuestion,
                    condition: $condition
                )
            ) {
                // One condition is not fulfilled.
                return false;
            }
        }

        return true;
    }

    private function isAnyJumpFulfilledForQuestion(
        AbstractQuestion $question,
        iterable $responses
    ): bool {
        if ($question->hasAlwaysJumpDestinationQuestion()) {
            return true;
        }

        if (0 === \count(value: $question->getJumps())) {
            return false;
        }

        foreach ($question->getJumps() as $jump) {
            if ($this->isJumpFulfilledForQuestion(jump: $jump, responses: $responses)) {
                return true;
            }
        }

        return false;
    }

    private function validateQuestions(
        iterable $questionsToValidate,
        iterable $responses,
        Constraint $constraint
    ): void {
        if (
            $this->context->getObject() instanceof ProposalAnalysis
            && null !== $this->context->getRoot()
        ) {
            $formOptions = $this->context
                ->getRoot()
                ->getConfig()
                ->getOptions()
            ;
            if (isset($formOptions['is_draft']) && true === $formOptions['is_draft']) {
                return;
            }
        }

        foreach ($questionsToValidate as $question) {
            if ($question->isRequired() && !$this->hasResponseForQuestion(question: $question, responses: $responses)) {
                $this->context
                    ->buildViolation(message: $constraint->message)
                    ->atPath(path: 'responses')
                    ->setParameter(key: 'missing', value: $question->getId())
                    ->addViolation()
                ;

                return;
            }
        }
    }

    private function getQuestions(Constraint $constraint, $object): iterable
    {
        $questionsQaq = [];
        if ('registrationForm' === $constraint->formField) {
            $form = $this->formRepo->findCurrent();

            $questionsQaq = $form->getQuestionsArray();
        } else {
            $accessor = PropertyAccess::createPropertyAccessor();
            $form = $accessor->getValue(objectOrArray: $object, propertyPath: $constraint->formField);

            $questionsQaq = $form->getQuestionsArray();
        }

        usort(array: $questionsQaq, callback: fn ($a, $b) => $a->getPosition() <=> $b->getPosition());

        // Turn qaq into questions
        $questions = [];
        foreach ($questionsQaq as $qaq) {
            $questions[] = $qaq->getQuestion();
        }

        return $questions;
    }

    private function getResponseForQuestion(
        AbstractQuestion $question,
        iterable $responses
    ): ?AbstractResponse {
        foreach ($responses as $response) {
            if ($response->getQuestion() === $question) {
                return $response;
            }
        }

        return null;
    }

    private function hasResponseForQuestion(AbstractQuestion $question, iterable $responses): bool
    {
        foreach ($responses as $response) {
            if ($response->getQuestion() === $question) {
                if ($response instanceof MediaResponse) {
                    return $response->getMedias()->count() > 0;
                }

                $value = $response->getValue();

                if ($value instanceof Collection && $value->count() > 0) {
                    return true;
                }

                if (
                    \is_array(value: $value)
                    && (\count(value: $value['labels']) > 0 || null !== $value['other'])
                ) {
                    return true;
                }
                if (\is_string(value: $value) && '' !== $value) {
                    return true;
                }

                return false;
            }
        }

        return false;
    }
}
