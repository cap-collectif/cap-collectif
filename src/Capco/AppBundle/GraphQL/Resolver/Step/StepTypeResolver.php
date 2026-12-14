<?php

namespace Capco\AppBundle\GraphQL\Resolver\Step;

use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Entity\Steps\PresentationStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\RankingStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class StepTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke(AbstractStep $step): Type
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();

        if ($step instanceof SelectionStep) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewSelectionStep');
            }

            return $this->typeResolver->resolve(alias: 'InternalSelectionStep');
        }
        if ($step instanceof CollectStep) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewCollectStep');
            }

            return $this->typeResolver->resolve(alias: 'InternalCollectStep');
        }
        if ($step instanceof PresentationStep) {
            return $this->typeResolver->resolve(alias: 'PresentationStep');
        }
        if ($step instanceof QuestionnaireStep) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewQuestionnaireStep');
            }

            return $this->typeResolver->resolve(alias: 'InternalQuestionnaireStep');
        }
        if ($step instanceof ConsultationStep) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewConsultationStep');
            }

            return $this->typeResolver->resolve(alias: 'InternalConsultationStep');
        }
        if ($step instanceof OtherStep) {
            return $this->typeResolver->resolve(alias: 'OtherStep');
        }
        if ($step instanceof RankingStep) {
            return $this->typeResolver->resolve(alias: 'RankingStep');
        }

        if ($step instanceof DebateStep) {
            return $this->typeResolver->resolve(alias: 'InternalDebateStep');
        }

        throw new UserError(message: 'Could not resolve type of Step.');
    }
}
