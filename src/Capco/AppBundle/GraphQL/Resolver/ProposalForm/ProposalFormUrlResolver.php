<?php

namespace Capco\AppBundle\GraphQL\Resolver\ProposalForm;

use Capco\AppBundle\Entity\ProposalForm;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\RouterInterface;

class ProposalFormUrlResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(ProposalForm $proposalForm): string
    {
        $step = $proposalForm->getStep();
        $project = $proposalForm->getProject();

        if (!$project || !$step) {
            return '';
        }

        return $this->router->generate(
            name: 'app_project_show_collect',
            parameters: [
                'projectSlug' => $project->getSlug(),
                'stepSlug' => $step->getSlug(),
            ],
            referenceType: true
        );
    }
}
