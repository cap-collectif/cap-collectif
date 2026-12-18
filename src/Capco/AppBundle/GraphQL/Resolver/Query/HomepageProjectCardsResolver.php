<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Enum\HomePageProjectsSectionConfigurationDisplayMode;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Resolver\SectionResolver;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class HomepageProjectCardsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly QueryProjectsResolver $projectsQuery,
        private readonly SectionResolver $sections,
        private readonly RequestStack $requestStack,
    ) {}

    /** @return null|array{nodes: list<Project>, showAll: bool} */
    public function __invoke(Section $section, ?User $viewer): ?array
    {
        if ('projects' !== $section->getType() || !$this->sections->isDisplayable(section: $section)) {
            return null;
        }

        $count = $this->projects->countPublished(viewer: $viewer);
        if (0 === $count) {
            return null;
        }

        if (HomePageProjectsSectionConfigurationDisplayMode::CUSTOM === $section->getDisplayMode()) {
            $cards = [];
            foreach ($section->getSectionProjects() as $selection) {
                $project = $selection->getProject();
                if ($project->viewerCanSee(viewer: $viewer)) {
                    $cards[] = $project;
                }
            }

            return ['nodes' => $cards, 'showAll' => true];
        }

        $limit = $section->getNbObjects() ?? 3;
        $projects = $this->projectsQuery->resolve(
            args: new Argument(rawArguments: ['first' => $limit]),
            request: $this->requestStack,
            viewer: $viewer
        );
        $nodes = [];
        foreach ($projects->getEdges() as $edge) {
            $nodes[] = $edge->getNode();
        }

        return [
            'nodes' => $nodes,
            'showAll' => $count > $limit,
        ];
    }
}
