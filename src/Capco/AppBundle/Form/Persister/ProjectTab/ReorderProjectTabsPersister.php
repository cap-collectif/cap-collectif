<?php

namespace Capco\AppBundle\Form\Persister\ProjectTab;

use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;

class ReorderProjectTabsPersister extends AbstractProjectTabPersister
{
    /**
     * @return array<string, mixed>
     */
    public function persist(Argument $input, User $viewer): array
    {
        $project = $this->getProject(projectId: (string) $input->offsetGet(offset: 'projectId'), viewer: $viewer);
        if (!$project) {
            return ['project' => null, 'errorCode' => self::PROJECT_NOT_FOUND];
        }

        $tabIds = $input->offsetGet(offset: 'tabIds');
        if (!\is_array(value: $tabIds) || \count(value: $tabIds) !== \count(value: $project->getTabs())) {
            return ['project' => null, 'errorCode' => self::INVALID_REORDER];
        }

        $resolvedIds = [];
        foreach ($tabIds as $index => $tabId) {
            $projectTab = $this->getProjectTab(tabId: (string) $tabId, viewer: $viewer);
            if (!$projectTab || $projectTab->getProject()?->getId() !== $project->getId()) {
                return ['project' => null, 'errorCode' => self::INVALID_REORDER];
            }

            if (\in_array(needle: $projectTab->getId(), haystack: $resolvedIds, strict: true)) {
                return ['project' => null, 'errorCode' => self::INVALID_REORDER];
            }
            $resolvedIds[] = $projectTab->getId();
            $projectTab->setPosition(position: $index + 1);
        }

        $this->em->flush();
        $this->em->refresh($project);

        return ['project' => $project, 'errorCode' => null];
    }
}
