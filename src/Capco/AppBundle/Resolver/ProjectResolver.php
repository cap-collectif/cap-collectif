<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Repository\ProjectRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class ProjectResolver
{
    public function __construct(
        protected ProjectRepository $projectRepository,
        protected RouterInterface $router,
        protected RequestStack $requestStack
    ) {}

    public function resolveAdminEditUrl(Project $project, bool $absolute = true): string
    {
        return $this->router->generate(
            name: 'admin_capco_app_project_edit',
            parameters: [
                'id' => $project->getId(),
                '_locale' => $this->requestStack->getCurrentRequest()->getLocale(),
            ],
            referenceType: $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::RELATIVE_PATH
        );
    }

    public function resolveIndexUrl(bool $absolute = true): string
    {
        return $this->router->generate(
            name: 'app_project',
            parameters: ['_locale' => $this->requestStack->getCurrentRequest()->getLocale()],
            referenceType: $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::RELATIVE_PATH
        );
    }
}
