<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;

class StepResolver
{
    public function __construct(
        private readonly UrlResolver $urlResolver
    ) {}

    public function getLink(?AbstractStep $step = null, bool $absolute = false): string
    {
        return $this->urlResolver->getObjectUrl(object: $step, absolute: $absolute);
    }

    public function getFirstStepLinkForProject(Project $project, bool $absolute = false): string
    {
        return $this->getLink(step: $project->getFirstStep(), absolute: $absolute);
    }

    public function getCurrentStepLinkForProject(Project $project, bool $absolute = false): string
    {
        return $this->getLink(step: $project->getCurrentStep(), absolute: $absolute);
    }
}
