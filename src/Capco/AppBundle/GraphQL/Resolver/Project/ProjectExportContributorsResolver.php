<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Project;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class ProjectExportContributorsResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(Project $project): string
    {
        return $this->router->generate(
            name: 'app_export_project_contributors',
            parameters: [
                'projectId' => $project->getId(),
            ],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );
    }
}
