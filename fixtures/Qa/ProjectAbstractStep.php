<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;

return (static function (): Generator {
    yield 'pasBP1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBP1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepBP', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectBP', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasBP2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBP2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepBPAnalyse', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectBP', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasBP3' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBP3');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepBPVote', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectBP', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'qaPasPetitionThreshold' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'qaPasPetitionThreshold');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'qaProjectPetitionThreshold', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'qaPasPetitionReview' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'qaPasPetitionReview');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'qaSelectionStepPetitionReview', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'qaProjectPetitionThreshold', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'qaPasPetitionSecretBallot' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'qaPasPetitionSecretBallot');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'qaSelectionStepPetitionSecretBallot', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'qaProjectPetitionThreshold', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'qaPasPetitionClosed' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'qaPasPetitionClosed');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionClosed', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'qaProjectPetitionClosedStep', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };
})();
