<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\AbstractStep;

return (static function (): Generator {
    yield 'statusBPAnalysing' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusBPAnalysing');
        $status->setName(name: 'Sous analyse');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepBPAnalyse', class: AbstractStep::class));
        $status->setColor(color: 'warning');
    };

    yield 'statusBPToVote' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusBPToVote');
        $status->setName(name: 'Mis au vote');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepBPAnalyse', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusBPNotFeasible' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusBPNotFeasible');
        $status->setName(name: 'Non réalisable');
        $status->setPosition(position: 2);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepBPAnalyse', class: AbstractStep::class));
        $status->setColor(color: 'danger');
    };

    yield 'statusBPVote' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusBPVote');
        $status->setName(name: 'Mis au vote');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepBPVote', class: AbstractStep::class));
        $status->setColor(color: 'primary');
    };

    yield 'qaStatusPetitionSigning' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'qaStatusPetitionSigning');
        $status->setName(name: 'Ouverte aux signatures');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'qaStatusPetitionClosed' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'qaStatusPetitionClosed');
        $status->setName(name: 'Collecte de signatures terminée');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
        $status->setColor(color: 'info');
    };

    yield 'qaStatusPetitionReview' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'qaStatusPetitionReview');
        $status->setName(name: 'En cours d\'examen');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'qaSelectionStepPetitionReview', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'qaStatusPetitionReviewLong' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'qaStatusPetitionReviewLong');
        $status->setName(name: 'En cours d\'examen par la commission des pétitions de l\'assemblée');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'qaSelectionStepPetitionReview', class: AbstractStep::class));
        $status->setColor(color: 'warning');
    };
})();
