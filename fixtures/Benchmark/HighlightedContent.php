<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\HighlightedProject;
use Capco\AppBundle\Entity\Project;

return (static function (): Generator {
    yield 'highlightedProject1' => static function (PlatformFixtures $fixtures): Generator {
        $highlightedProject = new HighlightedProject();

        yield $highlightedProject;
        $highlightedProject->setPosition(position: 1);
        $highlightedProject->setProject(project: $fixtures->getReference(name: 'project3', class: Project::class));
    };
})();
