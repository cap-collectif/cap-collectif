<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;

return (static function (): Generator {
    yield 'questionnairestep1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestep1');
        $questionnaireStep->setTitle(title: 'Questionnaire des JO 2024');
        $questionnaireStep->setLabel(label: 'Questionnaire');
        $questionnaireStep->setBody(body: 'Insert Long Text here');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
        $questionnaireStep->setVerification(verification: 'sms');
    };

    yield 'questionnairestep2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestep2');
        $questionnaireStep->setTitle(title: 'Questionnaire');
        $questionnaireStep->setLabel(label: 'Questionnaire');
        $questionnaireStep->setBody(body: 'Insert Long Text here');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
    };

    yield 'questionnairestepJump' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestepJump');
        $questionnaireStep->setTitle(title: 'Etape de questionnaire avec questionnaire sauts conditionnels');
        $questionnaireStep->setLabel(label: 'Questionnaire conditionnel');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
        $questionnaireStep->setBody(body: 'Insert Long Text here');
    };

    yield 'questionnairestepJump2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestepJump2');
        $questionnaireStep->setTitle(title: 'Essais de sauts conditionnels');
        $questionnaireStep->setLabel(label: 'Questionnaire conditionnel');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
        $questionnaireStep->setBody(body: 'Insert Long Text here');
    };

    yield 'questionnairestep3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestep3');
        $questionnaireStep->setTitle(title: 'Etape de questionnaire fermée');
        $questionnaireStep->setLabel(label: 'Questionnaire');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2016-09-27'));
        $questionnaireStep->setBody(body: 'Insert Long Text here');
    };

    yield 'questionnairestep4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestep4');
        $questionnaireStep->setTitle(title: 'Questionnaire step pour admins');
        $questionnaireStep->setLabel(label: 'Questionnaire');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2016-09-27'));
        $questionnaireStep->setBody(body: 'Insert Long Text here');
    };

    yield 'questionnairestep5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestep5');
        $questionnaireStep->setTitle(title: 'Questionnaire step pour group2');
        $questionnaireStep->setLabel(label: 'Questionnaire');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2016-09-27'));
        $questionnaireStep->setBody(body: 'Insert Long Text here');
    };

    yield 'questionnaireStepLotChoices' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnaireStepLotChoices');
        $questionnaireStep->setTitle(title: 'Questionnaire avec beaucoup de choix');
        $questionnaireStep->setLabel(label: 'Questionnaire choix');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2020-01-01'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2028-09-27'));
        $questionnaireStep->setBody(body: 'Une étape avec un questionnaire avec beaucoup de choix');
    };

    yield 'questionnaireStepExport' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnaireStepExport');
        $questionnaireStep->setTitle(title: 'Questionnaire export');
        $questionnaireStep->setLabel(label: 'Questionnaire export');
        $questionnaireStep->setBody(body: 'Test vote majoritaire');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2019-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2057-09-01'));
    };

    yield 'questionnairestepFood1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestepFood1');
        $questionnaireStep->setTitle(title: 'Questionnaire food');
        $questionnaireStep->setLabel(label: 'Questionnaire avec tout');
        $questionnaireStep->setBody(body: 'Bienvenue !');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2020-09-11'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
    };

    yield 'questionnaireStepProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnaireStepProjectWithOwner');
        $questionnaireStep->setTitle(title: 'Questionnaire administrateur de projet');
        $questionnaireStep->setLabel(label: 'Questionnaire qui dénonce');
        $questionnaireStep->setBody(body: 'Ici ça va pookie fort');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2020-09-11'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
    };

    yield 'questionnaireStepProjectWithOwner2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnaireStepProjectWithOwner2');
        $questionnaireStep->setTitle(title: 'Questionnaire administrateur de projet 2');
        $questionnaireStep->setLabel(label: 'Questionnaire qui dénonce 2');
        $questionnaireStep->setBody(body: 'hey');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2020-09-11'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
    };

    yield 'questionnairestep6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'questionnairestep6');
        $questionnaireStep->setTitle(title: 'Questionnaire avec des conditions requises');
        $questionnaireStep->setLabel(label: 'Faut répondre au questionnaire pour avoir un bonbon');
        $questionnaireStep->setBody(body: 'Insert Long Text here');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2014-09-27'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
    };

    yield 'qStepProjectAnonymousQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'qStepProjectAnonymousQuestionnaire');
        $questionnaireStep->setTitle(title: 'Questionnaire step anonymous');
        $questionnaireStep->setLabel(label: 'Questionnaire step anonymous');
        $questionnaireStep->setBody(body: 'hey');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2020-09-11'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
    };

    yield 'qStepOwnerAnonQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'qStepOwnerAnonQuestionnaire');
        $questionnaireStep->setTitle(title: 'Questionnaire step anonymous project owner');
        $questionnaireStep->setLabel(label: 'Questionnaire step anonymous project owner');
        $questionnaireStep->setBody(body: 'hey');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2020-09-11'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
    };

    yield 'qStepOrga' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'qStepOrga');
        $questionnaireStep->setTitle(title: 'Questionnaire step organization');
        $questionnaireStep->setLabel(label: 'Questionnaire step organization');
        $questionnaireStep->setBody(body: 'hey');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2020-09-11'));
        $questionnaireStep->setEndAt(endAt: new DateTime(datetime: '2060-09-27'));
    };

    yield 'qStepEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireStep = new QuestionnaireStep();

        yield $questionnaireStep;
        $questionnaireStep->setId(id: 'qStepEmailing');
        $questionnaireStep->setTitle(title: 'Questionnaire pour campagne emailing');
        $questionnaireStep->setLabel(label: 'Questionnaire campagne emailing');
        $questionnaireStep->setBody(body: 'Ceci est un questionnaire pour une campagne emailing');
        $questionnaireStep->setStartAt(startAt: new DateTime(datetime: '2025-07-04'));
        $questionnaireStep->setTimeless(timeless: true);
    };
})();
