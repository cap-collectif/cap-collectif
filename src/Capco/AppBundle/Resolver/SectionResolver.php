<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Repository\SectionRepository;
use Capco\AppBundle\Toggle\Manager;

class SectionResolver extends PositionableResolver
{
    public function __construct(SectionRepository $repository, Manager $toggleManager)
    {
        parent::__construct(repository: $repository, toggleManager: $toggleManager);
    }

    public function isDisplayable(Section $section): bool
    {
        return $section->isEnabled() && $this->isFeatureVisible(object: $section);
    }
}
