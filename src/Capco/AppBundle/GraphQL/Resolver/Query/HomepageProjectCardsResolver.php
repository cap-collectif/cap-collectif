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
        if ('projects' !== $section->getType() || !$this->sections->isDisplayable($section)) {
            return null;
        }

        $count = $this->projects->countPublished($viewer);
        if (0 === $count) {
            return null;
        }

        if (HomePageProjectsSectionConfigurationDisplayMode::CUSTOM === $section->getDisplayMode()) {
            $cards = $section->getSectionProjects()
                ->map(static fn ($selection) => $selection->getProject())
                ->filter(static fn ($project) => $project->viewerCanSee($viewer))
            ;

            return ['nodes' => array_values($cards->toArray()), 'showAll' => true];
        }

        $limit = $section->getNbObjects() ?? 3;
        $projects = $this->projectsQuery->resolve(new Argument(['first' => $limit]), $this->requestStack, $viewer);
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
