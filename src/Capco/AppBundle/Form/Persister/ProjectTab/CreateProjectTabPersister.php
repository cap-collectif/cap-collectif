<?php

namespace Capco\AppBundle\Form\Persister\ProjectTab;

use Capco\AppBundle\Entity\ProjectTab;
use Capco\AppBundle\Entity\ProjectTabEvents;
use Capco\AppBundle\Entity\ProjectTabNews;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;

class CreateProjectTabPersister extends AbstractProjectTabPersister
{
    /**
     * @param class-string<ProjectTab> $projectTabClass
     *
     * @return array<string, mixed>
     */
    public function persist(string $projectTabClass, Argument $input, User $viewer): array
    {
        $project = $this->getProject(projectId: (string) $input->offsetGet(offset: 'projectId'), viewer: $viewer);
        if (!$project) {
            return ['projectTab' => null, 'errorCode' => self::PROJECT_NOT_FOUND];
        }

        if (\count(value: $project->getTabs()) >= self::MAX_TABS) {
            return ['projectTab' => null, 'errorCode' => self::TAB_LIMIT_REACHED];
        }

        /** @var ProjectTab $projectTab */
        $projectTab = new $projectTabClass();
        $projectTab
            ->setProject(project: $project)
            ->setPosition(position: \count(value: $project->getTabs()) + 1)
        ;

        $errorCode = $this->validateCommonFields(projectTab: $projectTab, input: $input);
        if ($errorCode) {
            return ['projectTab' => null, 'errorCode' => $errorCode];
        }

        $errorCode = $this->validateTypeSpecificFields(projectTab: $projectTab, input: $input, viewer: $viewer);
        if ($errorCode) {
            return ['projectTab' => null, 'errorCode' => $errorCode];
        }

        $project->addTab(tab: $projectTab);
        $this->em->persist($projectTab);
        $this->em->flush();

        return ['projectTab' => $projectTab, 'errorCode' => null];
    }

    private function validateTypeSpecificFields(ProjectTab $projectTab, Argument $input, User $viewer): ?string
    {
        if ($projectTab instanceof ProjectTabNews) {
            return $this->replaceNewsItems(projectTab: $projectTab, input: $input, viewer: $viewer);
        }

        if ($projectTab instanceof ProjectTabEvents) {
            return $this->replaceEventItems(projectTab: $projectTab, input: $input, viewer: $viewer);
        }

        return $this->validateBody(projectTab: $projectTab, input: $input);
    }
}
