<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;

return (static function (): Generator {
    yield 'pas1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };
})();
