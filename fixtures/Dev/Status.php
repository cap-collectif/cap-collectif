<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\AbstractStep;

return (static function (): Generator {
    yield 'status1' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status1');
        $status->setName(name: 'En cours');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep1', class: AbstractStep::class));
        $status->setColor(color: 'info');
    };

    yield 'status2' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status2');
        $status->setName(name: 'Approuvé');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep1', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'status3' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status3');
        $status->setName(name: 'Rejeté');
        $status->setPosition(position: 2);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep1', class: AbstractStep::class));
        $status->setColor(color: 'danger');
    };

    yield 'status4' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status4');
        $status->setName(name: 'Soumis au vote');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionstep1', class: AbstractStep::class));
        $status->setColor(color: 'info');
    };

    yield 'status5' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status5');
        $status->setName(name: 'Vote gagné');
        $status->setPosition(position: 2);
        $status->setStep(step: $fixtures->getReference(name: 'selectionstep1', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'status6' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status6');
        $status->setName(name: 'Vainqueur');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionstep2', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'status7' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status7');
        $status->setName(name: 'En cours');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep4', class: AbstractStep::class));
        $status->setColor(color: 'info');
    };

    yield 'status8' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status8');
        $status->setName(name: 'Coroned');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep13', class: AbstractStep::class));
        $status->setColor(color: 'danger');
    };

    yield 'status9' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status9');
        $status->setName(name: 'confined');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep13', class: AbstractStep::class));
        $status->setColor(color: 'info');
    };

    yield 'status10' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status10');
        $status->setName(name: 'gestes barrièred');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectstep13', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'status11' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'status11');
        $status->setName(name: 'Favoris');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionstep9', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusIdfCollect1' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfCollect1');
        $status->setName(name: 'Nouveau projet');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectstepIdf', class: AbstractStep::class));
        $status->setColor(color: 'info');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:01'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfAnalyse1' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfAnalyse1');
        $status->setName(name: 'Déjà réalisé');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: AbstractStep::class));
        $status->setColor(color: 'danger');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:02'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfAnalyse2' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfAnalyse2');
        $status->setName(name: 'Soumis aux votes');
        $status->setPosition(position: 2);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: AbstractStep::class));
        $status->setColor(color: 'info');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:03'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfAnalyse3' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfAnalyse3');
        $status->setName(name: 'Hors cadre');
        $status->setPosition(position: 3);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: AbstractStep::class));
        $status->setColor(color: 'danger');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:04'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfAnalyse4' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfAnalyse4');
        $status->setName(name: 'En cours d\'analyse');
        $status->setPosition(position: 4);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: AbstractStep::class));
        $status->setColor(color: 'success');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:05'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfVote1' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfVote1');
        $status->setName(name: 'Soumis aux votes');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepIdfVote', class: AbstractStep::class));
        $status->setColor(color: 'info');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:06'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfWinner1' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfWinner1');
        $status->setName(name: 'Projet à l\'étude');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepIdfWiners', class: AbstractStep::class));
        $status->setColor(color: 'info');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:07'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfWinner2' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfWinner2');
        $status->setName(name: 'Projet en cours de réalisation');
        $status->setPosition(position: 2);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepIdfWiners', class: AbstractStep::class));
        $status->setColor(color: 'info');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:08'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfWinner3' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfWinner3');
        $status->setName(name: 'Projet réalisé');
        $status->setPosition(position: 3);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepIdfWiners', class: AbstractStep::class));
        $status->setColor(color: 'info');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:09'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusVoteAvecClassement' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusVoteAvecClassement');
        $status->setName(name: 'En cours d\'analyse');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionstepVoteClassement', class: AbstractStep::class));
        $status->setColor(color: 'success');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:05'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusIdfCollect3' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusIdfCollect3');
        $status->setName(name: 'Nouveau projet');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectstepIdf3', class: AbstractStep::class));
        $status->setColor(color: 'info');
        $createdAt = (new DateTime(datetime: '2021-01-01 00:00:01'));
        $status->setCreatedAt(createdAt: $createdAt);
        $status->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'statusCollectStepProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusCollectStepProjectWithOwner');
        $status->setName(name: 'Rejeté');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectStepProjectWithOwner', class: AbstractStep::class));
        $status->setColor(color: 'danger');
    };

    yield 'statusCollectStepProjectWithOwner2' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusCollectStepProjectWithOwner2');
        $status->setName(name: 'Ok');
        $status->setPosition(position: 2);
        $status->setStep(step: $fixtures->getReference(name: 'collectStepProjectWithOwner', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusSelectionStepVoteEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusSelectionStepVoteEmailing');
        $status->setName(name: 'SelectVote');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepVoteEmailing', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusSelectionStepNoVoteEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusSelectionStepNoVoteEmailing');
        $status->setName(name: 'SelectNoVote');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepNoVoteEmailing', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusCollectStepVoteEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusCollectStepVoteEmailing');
        $status->setName(name: 'CollectVote');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectStepVoteEmailing', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusCollectStepNoVoteEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusCollectStepNoVoteEmailing');
        $status->setName(name: 'CollectNoVote');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectStepNoVoteEmailing', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusPetitionSigning' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusPetitionSigning');
        $status->setName(name: 'Ouverte aux signatures');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusPetitionClosed' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusPetitionClosed');
        $status->setName(name: 'Collecte de signatures terminée');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
        $status->setColor(color: 'info');
    };

    yield 'statusPetitionReview' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusPetitionReview');
        $status->setName(name: 'En cours d\'examen');
        $status->setPosition(position: 0);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepPetitionReview', class: AbstractStep::class));
        $status->setColor(color: 'success');
    };

    yield 'statusPetitionReviewLong' => static function (PlatformFixtures $fixtures): Generator {
        $status = new Status();

        yield $status;
        $status->setId(id: 'statusPetitionReviewLong');
        $status->setName(name: 'En cours d\'examen par la commission des pétitions de l\'assemblée');
        $status->setPosition(position: 1);
        $status->setStep(step: $fixtures->getReference(name: 'selectionStepPetitionReview', class: AbstractStep::class));
        $status->setColor(color: 'warning');
    };
})();
