<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\CollectStep;

return (static function (): Generator {
    yield 'priorModerationEmailStep' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'priorModerationEmailStep');
        $collectStep->setTitle(title: 'Pétitions modérées avec email');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Dépôt soumis à modération');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2015-01-01')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2060-01-01')));
        $collectStep->setVoteType(voteType: 0);
        $collectStep->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
    };

    yield 'priorModerationStep' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'priorModerationStep');
        $collectStep->setTitle(title: 'Dépôt modéré Cypress');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Dépôt soumis à modération');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2015-01-01')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2060-01-01')));
        $collectStep->setVoteType(voteType: 0);
        $collectStep->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
    };

    yield 'collectstep1' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep1');
        $collectStep->setTitle(title: 'Collecte des propositions');
        $collectStep->setSlug(slug: 'collecte-des-propositions');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2015-01-01')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2060-01-01')));
        $collectStep->setVoteType(voteType: 0);
        $collectStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'status1', class: Status::class));
    };

    yield 'collectStepWithVote' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepWithVote');
        $collectStep->setTitle(title: 'Dépôt avec vote');
        $collectStep->setLabel(label: 'Le dépôt voté');
        $collectStep->setIsEnabled(isEnabled: true);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '+ 1 days'));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2060-01-01'))->modify(modifier: '+ 1 days'));
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVotesHelpText(votesHelpText: '<p>Il faut voter</p>');
    };

    yield 'collectstep2' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep2');
        $collectStep->setTitle(title: 'Collecte des propositions fermée');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2016-01-01')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2018-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstep3' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep3');
        $collectStep->setTitle(title: 'Collecte des propositions');
        $collectStep->setSlug(slug: 'collecte-des-propositions-1');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2017-01-01')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2019-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstep4' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep4');
        $collectStep->setTitle(title: 'Collecte des propositions privée');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2017-06-01')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2019-02-01')));
        $collectStep->setPrivate(private: true);
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstep5' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep5');
        $collectStep->setTitle(title: 'Collecte des propositions avec vote simple');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2017-05-01')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2060-01-01')));
        $collectStep->setVoteType(voteType: 1);
    };

    yield 'collectstep6' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep6');
        $collectStep->setTitle(title: 'Dépôt fermé');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2017-05-05')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2019-03-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstep7' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep7');
        $collectStep->setTitle(title: 'Collecte avec vote simple limité');
        $collectStep->setSlug(slug: 'collecte-avec-vote-simple-limite-1');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2017-08-05')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2019-03-05')));
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVotesLimit(limit: 1);
    };

    yield 'collectstep8' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep8');
        $collectStep->setTitle(title: 'Collecte avec vote simple limité');
        $collectStep->setSlug(slug: 'collecte-avec-vote-simple-limite-2');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: null);
        $collectStep->setEndAt(endAt: null);
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVotesLimit(limit: 1);
    };

    yield 'collectstepVoteClassement' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepVoteClassement');
        $collectStep->setTitle(title: 'Collecte avec vote classement limité');
        $collectStep->setLabel(label: 'Dépôt avec vote classement limité');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2017-09-05')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2030-01-01')));
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVotesMin(votesMin: 3);
        $collectStep->setVotesLimit(limit: 3);
        $collectStep->setVotesRanking(value: true);
        $collectStep->setVoteThreshold(voteThreshold: 30);
        $collectStep->setRequirementsReason(requirementsReason: 'Vous devez habiter sur l\'une des 49 communes de la Métropole grenobloise et avoir au minimum 16 ans pour participer. Vos coordonnées de contact seront suceptibles d\'être utilisées pour des vérifications aléatoires.');
    };

    yield 'collectstep9' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep9');
        $collectStep->setTitle(title: 'Collecte des propositions pour La Force');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2018-09-05')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2060-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstep10' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep10');
        $collectStep->setTitle(title: 'Collecte des propositions pour conquérir le monde');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2018-09-25')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2031-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstep11' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep11');
        $collectStep->setTitle(title: 'Collecte des propositions pour la capcoBeer');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2018-09-26')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2032-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstep12' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep12');
        $collectStep->setTitle(title: 'Collecte des propositions libérer les nains de jardin');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2018-09-28')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2040-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectQuestionVoteAvecClassement' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectQuestionVoteAvecClassement');
        $collectStep->setTitle(title: 'Collecte des questions chez youpie');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2018-09-29')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2041-01-01')));
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVotesMin(votesMin: 2);
        $collectStep->setVotesLimit(limit: 2);
        $collectStep->setVotesRanking(value: true);
    };

    yield 'collectstepWithQuestions' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepWithQuestions');
        $collectStep->setTitle(title: 'Collecte des propositions avec questions');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2018-10-29')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2042-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstepWithQuestionsToTrash' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepWithQuestionsToTrash');
        $collectStep->setTitle(title: 'Collecte des propositions avec questions qui va etre jetee');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2018-10-29')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2042-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstep13' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep13');
        $collectStep->setTitle(title: 'Collecte des propositions pour analyse');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Ci-gît Balin, fils de Fundin, Seigneur de la Moria.');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: null);
        $collectStep->setEndAt(endAt: null);
        $collectStep->setVoteType(voteType: 1);
    };

    yield 'collectstepIdf' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepIdf');
        $collectStep->setTitle(title: 'Collecte des projets Idf (privée)');
        $collectStep->setLabel(label: 'Dépôt des projets');
        $collectStep->setPrivate(private: true);
        $collectStep->setBody(body: 'Avec un saut conditionel sur le formulaire de dépôt, et oui rien que ça.');
        $collectStep->setTimeless(timeless: false);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2020-01-04 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2021-01-04 12:00:00')));
        $collectStep->setVoteType(voteType: 0);
        $collectStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
        $collectStep->setAllowAuthorsToAddNews(allowAuthorsToAddNews: true);
    };

    yield 'collectstepFrench' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepfr');
        $collectStep->setTitle(title: 'Collecte des propositions pour la France');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2018-09-05')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2060-01-01')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectstepCorona' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepCorona');
        $collectStep->setTitle(title: 'Collecte de projets');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Déposez vos propositions pour se soutenir en cette période de confinement et de maladie');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2020-03-16')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2021-03-16')));
        $collectStep->setVoteType(voteType: 0);
    };

    yield 'collectStepExport' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepExport');
        $collectStep->setTitle(title: 'Etape de dépôt des exports');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Aie aie ouille, riska, riska.');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2020-03-16')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2030-03-16')));
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVotesMin(votesMin: 2);
        $collectStep->setVotesLimit(limit: 2);
        $collectStep->setVotesRanking(value: true);
    };

    yield 'collectStepCafetier' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepCafetier');
        $collectStep->setTitle(title: 'Soutenons nos bistros et cafés dans cette période difficile');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: '<p>Comment participer ? </br>Vous êtes cafetier : suivez les instructions du formulaire pour pouvoir recevoir des dons pour votre établissement.</br> Vous êtes citoyen.ne : déposez un don entre 5 et 100 € pour soutenir votre ou vos cafés préféré.s</p>');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2020-10-16')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2031-10-16')));
        $collectStep->setAllowAuthorsToAddNews(allowAuthorsToAddNews: true);
    };

    yield 'collectstepIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepIdf3');
        $collectStep->setTitle(title: 'Collecte des projets Idf BRP 3');
        $collectStep->setLabel(label: 'Dépôt des projets');
        $collectStep->setBody(body: 'Avec un saut conditionel sur le formulaire de dépôt, et oui rien que ça.');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2021-05-01 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2031-05-04 12:00:00')));
    };

    yield 'collectstepSmsVoteIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepSmsVoteIdf3');
        $collectStep->setTitle(title: 'Collecte vote par sms');
        $collectStep->setLabel(label: 'Collecte vote par sms');
        $collectStep->setBody(body: 'Collecte vote par sms');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2021-05-01 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2031-05-04 12:00:00')));
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVotesLimit(limit: 2);
    };

    yield 'collectStepClosedIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepClosedIdf3');
        $collectStep->setTitle(title: 'Étape fermée, mais on peut modifier les réseaux sociaux des propositions');
        $collectStep->setLabel(label: 'Dépôt des projets');
        $collectStep->setBody(body: 'Encore une super étape de dépôt');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2021-05-01 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2021-07-01 12:00:00')));
    };

    yield 'collectStepProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepProjectWithOwner');
        $collectStep->setTitle(title: 'Budget participatif du projet avec administrateur de projet');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Ouais le body ouais');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2020-10-16')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2031-10-16')));
    };

    yield 'collectSPhoneVerifRequire' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectSPhoneVerifRequire');
        $collectStep->setTitle(title: 'Budget participatif du projet avec condition requise SMS');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Body de l\'étape');
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2020-10-16')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2031-10-16')));
    };

    yield 'collectstepOrga' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepOrga');
        $collectStep->setTitle(title: 'Collecte step organisation');
        $collectStep->setLabel(label: 'Dépôt des projets organisation');
        $collectStep->setBody(body: 'Collecte step organisation body');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2022-05-01 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2031-05-04 12:00:00')));
    };

    yield 'collectstepOrga2' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstepOrga2');
        $collectStep->setTitle(title: 'Collecte des propositions privée');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Collecte des propositions privée');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: null);
        $collectStep->setEndAt(endAt: null);
        $collectStep->setPrivate(private: true);
        $collectStep->setVoteType(voteType: 2);
    };

    yield 'collectStepProposalArchiving' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepProposalArchiving');
        $collectStep->setTitle(title: 'Collecte des propositions avec archivage');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Collecte des propositions avec archivage');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2023-07-25 12:00:00')));
        $collectStep->setEndAt(endAt: null);
        $collectStep->setVoteType(voteType: 2);
        $collectStep->setVoteThreshold(voteThreshold: 2);
        $collectStep->setProposalArchivedTime(proposalArchivedTime: 10);
        $collectStep->setProposalArchivedUnitTime(proposalArchivedUnitTime: 'DAYS');
    };

    yield 'collectStepWorkflowVote' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepWorkflowVote');
        $collectStep->setTitle(title: 'Collecte des propositions parcours');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Collecte des propositions parcours');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2023-07-25 12:00:00')));
        $collectStep->setEndAt(endAt: null);
    };

    yield 'collectStepWorkflowVote2' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepWorkflowVote2');
        $collectStep->setTitle(title: 'Collecte des propositions parcours min 2 max 2');
        $collectStep->setLabel(label: 'Dépôt min 2 max 2');
        $collectStep->setBody(body: 'Collecte des propositions parcours min 2 max 2');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2023-07-25 12:00:00')));
        $collectStep->setEndAt(endAt: null);
    };

    yield 'collectStepWorkflowCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepWorkflowCollectVote');
        $collectStep->setTitle(title: 'Collecte des propositions + vote parcours min 3 max 5');
        $collectStep->setLabel(label: 'Dépôt + vote min 3 max 5');
        $collectStep->setBody(body: 'Collecte des propositions + vote parcours min 3 max 5');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2023-07-25 12:00:00')));
        $collectStep->setEndAt(endAt: null);
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVotesMin(votesMin: 3);
        $collectStep->setVotesLimit(limit: 5);
    };

    yield 'collectStepVoteEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepVoteEmailing');
        $collectStep->setTitle(title: 'Collecte des propositions pour emailing (vote)');
        $collectStep->setLabel(label: 'Collecte emailing (vote)');
        $collectStep->setBody(body: 'Ceci est une collecte pour emailing (vote)');
        $collectStep->setTimeless(timeless: false);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2023-07-25 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2023-09-25 12:00:00')));
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusCollectStepVoteEmailing', class: Status::class));
    };

    yield 'collectStepNoVoteEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepNoVoteEmailing');
        $collectStep->setTitle(title: 'Collecte des propositions pour emailing (no vote)');
        $collectStep->setLabel(label: 'Collecte emailing (no vote)');
        $collectStep->setBody(body: 'Ceci est une collecte pour emailing (no vote)');
        $collectStep->setTimeless(timeless: false);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2023-07-25 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2023-09-25 12:00:00')));
        $collectStep->setVoteType(voteType: 0);
        $collectStep->setDefaultStatus(defaultStatus: $fixtures->getReference(name: 'statusCollectStepNoVoteEmailing', class: Status::class));
    };

    yield 'collectStepPetitionThreshold' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepPetitionThreshold');
        $collectStep->setTitle(title: 'Dépôt et signature des pétitions');
        $collectStep->setLabel(label: 'Pétitions');
        $collectStep->setBody(body: 'À l’expiration du délai, chaque pétition publiée est archivée automatiquement, que le seuil de 150 000 signatures soit atteint ou non.');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2014-01-01 12:00:00')));
        $collectStep->setEndAt(endAt: null);
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVoteThreshold(voteThreshold: 150000);
        $collectStep->setProposalArchivedTime(proposalArchivedTime: 120);
        $collectStep->setProposalArchivedUnitTime(proposalArchivedUnitTime: 'MONTHS');
        $collectStep->setActionButtonLabel(actionButtonLabel: 'sign');
        $collectStep->setVoteButtonIcon(voteButtonIcon: 'pen');
    };

    yield 'collectStepPetitionClosed' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepPetitionClosed');
        $collectStep->setTitle(title: 'Dépôt et signature des pétitions (étape terminée)');
        $collectStep->setLabel(label: 'Pétitions closes');
        $collectStep->setBody(body: 'Étape terminée, on ne peut plus signer.');
        $collectStep->setTimeless(timeless: false);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2024-01-01 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2025-01-01 12:00:00')));
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVoteThreshold(voteThreshold: 150000);
        $collectStep->setActionButtonLabel(actionButtonLabel: 'sign');
        $collectStep->setVoteButtonIcon(voteButtonIcon: 'pen');
    };
})();
