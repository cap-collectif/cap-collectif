<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class HasRequiredNumberOfChoicesValidator extends ConstraintValidator
{
    public function validate($object, Constraint $constraint)
    {
        $question = $object->getQuestion();
        if (!$question instanceof MultipleChoiceQuestion) {
            return;
        }
        $rule = $question->getValidationRule();
        $value = $object->getValue();
        if ($rule && \is_array(value: $value)) {
            $valueLength = isset($value['labels']) ? \count(value: $value['labels']) : 0;
            $valueLength += isset($value['other']) ? 1 : 0;
            if (0 === $valueLength && !$question->isRequired()) {
                return;
            }
            if ('min' === $rule->getType() && $valueLength < $rule->getNumber()) {
                $this->context
                    ->buildViolation(message: 'error.answer.count.min')
                    ->atPath(path: 'value')
                    ->setParameter(key: 'nb', value: $rule->getNumber())
                    ->addViolation()
                ;

                return;
            }
            if ('max' === $rule->getType() && $valueLength > $rule->getNumber()) {
                $this->context
                    ->buildViolation(message: 'error.answer.count.max')
                    ->atPath(path: 'value')
                    ->setParameter(key: 'nb', value: $rule->getNumber())
                    ->addViolation()
                ;

                return;
            }
            if ('equal' === $rule->getType() && $valueLength !== $rule->getNumber()) {
                $this->context
                    ->buildViolation(message: 'error.answer.count.equal')
                    ->atPath(path: 'value')
                    ->setParameter(key: 'nb', value: $rule->getNumber())
                    ->addViolation()
                ;

                return;
            }
        }
    }
}
