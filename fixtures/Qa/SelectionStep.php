<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\SelectionStep;

return (static function (): Generator {
    yield 'selectionStepBPAnalyse' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepBPAnalyse');
        $selectionStep->setTitle(title: 'Analyse');
        $selectionStep->setLabel(label: 'Analyse');
        $selectionStep->setBody(body: 'Les projets déposés sont en cours d\'analyse par les services concernés.');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2024-02-01')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2031-12-31')));
        $selectionStep->setVoteType(voteType: 0);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusBPAnalysing', class: Status::class));
    };

    yield 'selectionStepBPVote' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepBPVote');
        $selectionStep->setTitle(title: 'Vote');
        $selectionStep->setLabel(label: 'Vote');
        $selectionStep->setBody(body: 'Votez pour vos projets préférés du budget participatif.');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2024-02-01')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2031-12-31')));
        $selectionStep->setVoteType(voteType: 2);
        $selectionStep->setVotesLimit(limit: 3);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusBPVote', class: Status::class));
    };

    yield 'qaSelectionStepPetitionReview' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'qaSelectionStepPetitionReview');
        $selectionStep->setTitle(title: 'Examen des pétitions');
        $selectionStep->setLabel(label: 'Examen');
        $selectionStep->setBody(body: 'Étape sans vote, les pétitions archivées y portent l\'étiquette « Archivée ».');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2026-01-01 12:00:00')));
        $selectionStep->setTimeless(timeless: true);
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setVoteType(voteType: 0);
    };

    yield 'qaSelectionStepPetitionSecretBallot' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'qaSelectionStepPetitionSecretBallot');
        $selectionStep->setTitle(title: 'Signature des pétitions à scrutin secret');
        $selectionStep->setLabel(label: 'Scrutin secret');
        $selectionStep->setBody(body: 'Étape à seuil et à scrutin secret, les résultats seront publiés en 2035.');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2026-01-01 12:00:00')));
        $selectionStep->setTimeless(timeless: true);
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setVoteThreshold(voteThreshold: 150000);
        $selectionStep->setSecretBallot(secretBallot: true);
        $selectionStep->setPublishedVoteDate(publishedVoteDate: (new DateTime(datetime: '2035-01-01 12:00:00')));
        $selectionStep->setActionButtonLabel(actionButtonLabel: 'sign');
        $selectionStep->setVoteButtonIcon(voteButtonIcon: 'pen');
    };
})();
