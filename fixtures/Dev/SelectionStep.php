<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\SelectionStep;

return (static function (): Generator {
    yield 'selectionstep1' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep1');
        $selectionStep->setTitle(title: 'Sélection');
        $selectionStep->setLabel(label: 'Sélection');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-04')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2050-11-03')));
        $selectionStep->setBody(body: 'Insert Long Text here');
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setVotesHelpText(votesHelpText: '<p>Bon vote</p>');
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'status4', class: Status::class));
    };

    yield 'selectionstep2' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep2');
        $selectionStep->setTitle(title: 'Vainqueur');
        $selectionStep->setLabel(label: 'Vainqueur');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-05')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2051-11-03')));
        $selectionStep->setBody(body: 'Insert Long Text here');
        $selectionStep->setVoteType(voteType: 0);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'status6', class: Status::class));
    };

    yield 'selectionstep3' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep3');
        $selectionStep->setTitle(title: 'Fermée');
        $selectionStep->setLabel(label: 'Fermée');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-06')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2019-01-01')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionstep4' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep4');
        $selectionStep->setTitle(title: 'Sélection avec vote selon le budget');
        $selectionStep->setLabel(label: 'Sélection');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-07')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2034-01-01')));
        $selectionStep->setVoteType(voteType: 2);
        $selectionStep->setVotesHelpText(votesHelpText: '<p>Bon vote</p>');
        $selectionStep->setBudget(budget: 3000000);
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionstep5' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep5');
        $selectionStep->setTitle(title: 'Sélection avec vote simple');
        $selectionStep->setLabel(label: 'Sélection');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-08')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2034-06-01')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setVotesHelpText(votesHelpText: '<p>Bon vote</p>');
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionstep6' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep6');
        $selectionStep->setTitle(title: 'Sélection à venir');
        $selectionStep->setLabel(label: 'Sélection');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2034-06-01')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2036-06-01')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionstep7' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep7');
        $selectionStep->setTitle(title: 'Réalisation');
        $selectionStep->setLabel(label: 'Réalisation');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setAllowingProgressSteps(allowingProgressSteps: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2032-06-01')));
        $selectionStep->setVoteType(voteType: 0);
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionstep8' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep8');
        $selectionStep->setTitle(title: 'Sélection avec vote budget limité');
        $selectionStep->setLabel(label: 'Sélection');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-09')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-06-02')));
        $selectionStep->setVoteType(voteType: 2);
        $selectionStep->setVotesLimit(limit: 1);
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionstep9' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep9');
        $selectionStep->setTitle(title: 'Étape Sélection');
        $selectionStep->setLabel(label: 'Sélection');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2022-11-09')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-06-02')));
        $selectionStep->setVoteType(voteType: 2);
        $selectionStep->setVotesLimit(limit: 1);
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionstepVoteClassement' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstepVoteClassement');
        $selectionStep->setTitle(title: 'Selection avec vote classement limité');
        $selectionStep->setLabel(label: 'Selection avec vote classement limité');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-10')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-07-02')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setVotesLimit(limit: 3);
        $selectionStep->setVotesRanking(value: true);
        $selectionStep->setRequirementsReason(requirementsReason: 'Vous devez habiter sur l\'une des 49 communes de la Métropole grenobloise et avoir au minimum 16 ans pour participer. Vos coordonnées de contact seront suceptibles d\'être utilisées pour des vérifications aléatoires.');
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionQuestionStepVoteClassement' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionQuestionStepVoteClassement');
        $selectionStep->setTitle(title: 'Selection de questions avec vote classement limité');
        $selectionStep->setLabel(label: 'Selection de questions avec vote classement limité');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-11')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setVotesLimit(limit: 3);
        $selectionStep->setVotesRanking(value: true);
        $selectionStep->setBody(body: 'Insert Long Text here');
    };

    yield 'selectionStepIdfAnalyse' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepIdfAnalyse');
        $selectionStep->setTitle(title: 'Etudes des projets');
        $selectionStep->setLabel(label: 'Etudes des projets');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-11')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 0);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
        $selectionStep->setBody(body: 'La pré-sélection est en cours ! Les votes seront ouverts le 27 mai, un peu de patience...');
        $selectionStep->setAllowAuthorsToAddNews(allowAuthorsToAddNews: true);
    };

    yield 'selectionStepIdfVote' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepIdfVote');
        $selectionStep->setTitle(title: 'Vote des Franciliens');
        $selectionStep->setLabel(label: 'Vote des Franciliens');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-11')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusIdfVote1', class: Status::class));
        $selectionStep->setBody(body: 'Franciliens, prêts à voter');
        $selectionStep->setAllowAuthorsToAddNews(allowAuthorsToAddNews: true);
    };

    yield 'selectionStepIdfWiners' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepIdfWiners');
        $selectionStep->setTitle(title: 'Le suivi des projets lauréats');
        $selectionStep->setLabel(label: 'Le suivi des projets lauréats');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-11')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 0);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusIdfWinner1', class: Status::class));
        $selectionStep->setBody(body: 'Gardez un oeil sur les projets !');
    };

    yield 'selectionStepExport' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepExport');
        $selectionStep->setTitle(title: 'selectionStepExport');
        $selectionStep->setLabel(label: 'Salamèche, je te choisis');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2019-11-11')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setVotesMin(votesMin: 3);
        $selectionStep->setVotesLimit(limit: 3);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusIdfWinner1', class: Status::class));
        $selectionStep->setBody(body: 'Attrapez les tous');
        $selectionStep->setVotesRanking(value: true);
    };

    yield 'selectionStepIdf3Analyse' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepIdf3Analyse');
        $selectionStep->setTitle(title: 'Etudes des projets');
        $selectionStep->setLabel(label: 'Etudes des projets');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2021-11-11')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 0);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
        $selectionStep->setBody(body: 'La pré-sélection est en cours ! Les votes seront ouverts le 27 juin, un peu de patience...');
        $selectionStep->setAllowAuthorsToAddNews(allowAuthorsToAddNews: true);
    };

    yield 'selectionStepIdf3Vote' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepIdf3Vote');
        $selectionStep->setTitle(title: 'Vote des Franciliens');
        $selectionStep->setLabel(label: 'Vote des Franciliens');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2021-11-11')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusIdfVote1', class: Status::class));
        $selectionStep->setBody(body: 'Franciliens, prêts à voter');
        $selectionStep->setAllowAuthorsToAddNews(allowAuthorsToAddNews: true);
        $selectionStep->setSecretBallot(secretBallot: true);
        $selectionStep->setVotesRanking(value: true);
        $selectionStep->setVotesMin(votesMin: 1);
        $selectionStep->setVotesLimit(limit: 3);
        $selectionStep->setPublishedVoteDate(publishedVoteDate: new DateTime(datetime: '2035-01-03'));
    };

    yield 'selectionStepIdf3Winners' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepId3fWinners');
        $selectionStep->setTitle(title: 'Le suivi des projets lauréats');
        $selectionStep->setLabel(label: 'Le suivi des projets lauréats');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2021-11-11')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusIdfWinner1', class: Status::class));
        $selectionStep->setBody(body: 'Gardez un oeil sur les projets !');
        $selectionStep->setSecretBallot(secretBallot: true);
        $selectionStep->setVotesRanking(value: true);
        $selectionStep->setVotesMin(votesMin: 1);
        $selectionStep->setVotesLimit(limit: 3);
        $selectionStep->setPublishedVoteDate(publishedVoteDate: new DateTime(datetime: '2022-01-03'));
    };

    yield 'selectionStepWorkflowVote1' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepWorkflowVote1');
        $selectionStep->setTitle(title: 'Vote parcours min 3 max 5');
        $selectionStep->setLabel(label: 'Vote parcours min 3 max 5');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2024-08-2')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setBody(body: 'Vote parcours');
        $selectionStep->setVotesMin(votesMin: 3);
        $selectionStep->setVotesLimit(limit: 5);
    };

    yield 'selectionStepWorkflowVote2' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepWorkflowVote2');
        $selectionStep->setTitle(title: 'Vote parcours min 2 max 2');
        $selectionStep->setLabel(label: 'Vote parcours min 2 max 2');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2024-08-2')));
        $selectionStep->setEndAt(endAt: (new DateTime(datetime: '2032-08-02')));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setBody(body: 'Vote parcours');
        $selectionStep->setVotesMin(votesMin: 2);
        $selectionStep->setVotesLimit(limit: 2);
    };

    yield 'selectionStepVoteEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepVoteEmailing');
        $selectionStep->setTitle(title: 'Sélection pour la campagne d\'emailing (vote)');
        $selectionStep->setLabel(label: 'Sélection emailing (vote)');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2025-07-01')));
        $selectionStep->setTimeless(timeless: true);
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusSelectionStepVoteEmailing', class: Status::class));
        $selectionStep->setBody(body: 'Faites votre sélection ! (vote)');
    };

    yield 'selectionStepNoVoteEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepNoVoteEmailing');
        $selectionStep->setTitle(title: 'Sélection pour la campagne d\'emailing (no vote)');
        $selectionStep->setLabel(label: 'Sélection emailing (no vote)');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2025-07-01')));
        $selectionStep->setTimeless(timeless: true);
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setVoteType(voteType: 0);
        $selectionStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusSelectionStepNoVoteEmailing', class: Status::class));
        $selectionStep->setBody(body: 'Faites votre sélection ! (no vote)');
    };

    yield 'selectionStepPetitionReview' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepPetitionReview');
        $selectionStep->setTitle(title: 'Examen des pétitions');
        $selectionStep->setLabel(label: 'Examen');
        $selectionStep->setBody(body: 'Étape sans vote, les pétitions archivées y portent l\'étiquette « Archivée ».');
        $selectionStep->setStartAt(startAt: (new DateTime(datetime: '2026-01-01 12:00:00')));
        $selectionStep->setTimeless(timeless: true);
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setVoteType(voteType: 0);
    };

    yield 'selectionStepPetitionSecretBallot' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionStepPetitionSecretBallot');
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
