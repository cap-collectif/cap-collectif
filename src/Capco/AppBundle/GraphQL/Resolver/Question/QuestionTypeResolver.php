<?php

namespace Capco\AppBundle\GraphQL\Resolver\Question;

use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\SectionQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class QuestionTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke(AbstractQuestion $question): Type
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($question instanceof SimpleQuestion) {
            if (
                'preview' === $currentSchemaName
                && AbstractQuestion::QUESTION_TYPE_MAJORITY_DECISION === $question->getType()
            ) {
                return $this->typeResolver->resolve(alias: 'PreviewMajorityQuestion');
            }

            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewSimpleQuestion');
            }

            if (AbstractQuestion::QUESTION_TYPE_MAJORITY_DECISION === $question->getType()) {
                return $this->typeResolver->resolve(alias: 'InternalMajorityQuestion');
            }

            return $this->typeResolver->resolve(alias: 'InternalSimpleQuestion');
        }
        if ($question instanceof MediaQuestion) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewMediaQuestion');
            }

            return $this->typeResolver->resolve(alias: 'InternalMediaQuestion');
        }
        if ($question instanceof MultipleChoiceQuestion) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewMultipleChoiceQuestion');
            }

            return $this->typeResolver->resolve(alias: 'InternalMultipleChoiceQuestion');
        }
        if ($question instanceof SectionQuestion) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewSectionQuestion');
            }

            return $this->typeResolver->resolve(alias: 'InternalSectionQuestion');
        }

        throw new UserError(message: 'Could not resolve type of Question.');
    }
}
