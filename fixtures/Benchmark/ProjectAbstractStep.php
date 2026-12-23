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
        $projectAbstractStep->setId(id: 'pas1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnaireStep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'project1', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'project2', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas3' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas3');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'project3', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas4' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas4');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'project3', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasDebate1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasDebate1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepCannabis', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectDebate', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };
})();
