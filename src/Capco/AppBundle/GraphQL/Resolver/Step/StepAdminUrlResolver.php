<?php

namespace Capco\AppBundle\GraphQL\Resolver\Step;

use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\RankingStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Doctrine\Common\Util\ClassUtils;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Routing\RouterInterface;

class StepAdminUrlResolver implements QueryInterface
{
    private const ADMIN_NEXT_STEP_TYPE = [
        OtherStep::class => 'other-step',
        QuestionnaireStep::class => 'questionnaire-step',
        ConsultationStep::class => 'consultation-step',
        CollectStep::class => 'collect-step',
        SelectionStep::class => 'selection-step',
        DebateStep::class => 'debate-step',
        RankingStep::class => 'ranking-step',
    ];

    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(AbstractStep $step, Argument $args): string
    {
        $operationType = $args->offsetGet(offset: 'operationType');

        $className = ClassUtils::getClass(object: $step);
        $stepType = self::ADMIN_NEXT_STEP_TYPE[$className];

        $baseUrl = $this->router->getContext()->getBaseUrl();
        $project = $step->getProject();
        $projectId = GlobalId::toGlobalId(type: 'Project', id: $project->getId());

        $splittedClassName = explode(separator: '\\', string: $className);
        $classNameWithoutNameSpace = end(array: $splittedClassName);
        $stepId = GlobalId::toGlobalId(type: $classNameWithoutNameSpace, id: $step->getId());

        $url = "{$baseUrl}/admin-next/project/{$projectId}/update-step/{$stepType}/{$stepId}";

        if (!$operationType) {
            return $url;
        }

        return "{$url}?operationType={$operationType}";
    }
}
