<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\NotificationsConfiguration\QuestionnaireNotificationConfiguration;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'questionnaire1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire1');
        $questionnaire->setTitle(title: 'Votre avis sur les JO 2024 à Paris');
        $questionnaire->setDescription(description: 'Les Jeux olympiques d\'été de 2024, officiellement appelés les Jeux de la XXXIIIᵉ olympiade de l\'ère moderne, seront célébrés en 2024 à Paris, en France, officiellement désignée lors de la 131ᵉ session du CIO à Lima, au Pérou, le 13 septembre 2017.');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestep1', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration1', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire2');
        $questionnaire->setTitle(title: 'Questionnaire de test');
        $questionnaire->setDescription(description: 'Tester c\'est douter');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestep2', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: false);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration2', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire3');
        $questionnaire->setTitle(title: 'Questionnaire dans une étape fermée');
        $questionnaire->setDescription(description: 'Je suis fermé mais bon pourquoi pas');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestep3', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration3', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire4');
        $questionnaire->setTitle(title: 'Questionnaire pour budget participatif');
        $questionnaire->setDescription(description: 'Le Budget Participatif permet ainsi aux citoyens parisiens d\'apporter des solutions à des problèmes qui les concernent directement');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration4', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire5');
        $questionnaire->setTitle(title: 'Questionnaire pour budget participatif disponible');
        $questionnaire->setDescription(description: 'Le Budget Participatif permet ainsi aux citoyens parisiens d\'apporter des solutions à des problèmes qui les concernent directement');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration5', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireWithJumps' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireWithJumps');
        $questionnaire->setTitle(title: 'El famoso questionnaire a branche');
        $questionnaire->setDescription(description: 'On appelle saut (ou branchement) en assembleur le fait de passer à une instruction autre que celle qui suit celle en cours en mémoire. En effet, en temps normal (c\'est-à-dire sans instruction contraire) le processeur exécute les instructions séquentiellement, il exécute l\'instruction située à l\'emplacement mémoire suivant. C\'est un registre spécial (le registre IP) qui indique l\'adresse de l\'instruction suivante à exécuter.');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestepJump', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationWithJumps', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire6');
        $questionnaire->setTitle(title: 'Questionnaire pour budget participatif de la Force');
        $questionnaire->setDescription(description: 'Star Wars est un univers de fantasy et de science-fiction créé par George Lucas. D\'abord conçue comme une trilogie cinématographique sortie entre 1977 et 1983, la saga s\'accroît ensuite, entre 1999 et 2005, de trois nouveaux films, qui racontent des événements antérieurs à la première trilogie.');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration6', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire7' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire7');
        $questionnaire->setTitle(title: 'Consultation pour conquerir le monde');
        $questionnaire->setDescription(description: 'Comment faire pour conquérir le monde ?');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration7', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire8' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire8');
        $questionnaire->setTitle(title: 'Consultation pour la capcoBeer');
        $questionnaire->setDescription(description: 'La bière est une boisson alcoolisée obtenue par fermentation alcoolique d\'un moût de produits végétaux amylacés tels que l\'orge, le maïs, le riz, la banane, le manioc...');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration8', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire9' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire9');
        $questionnaire->setTitle(title: 'Consultation pour la FLNJ');
        $questionnaire->setDescription(description: 'Le Front de libération des nains de jardin est un réseau de groupes informels se présentant comme une association à but non lucratif dont l\'objectif « vise à rendre la liberté des nains de jardin » en les transportant depuis les jardins de leurs propriétaires vers des lieux où ils sont considérés comme libres.');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration9', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireWithJumps2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireWithJumps2');
        $questionnaire->setTitle(title: 'Questionnaire saut conditionnel (tous les champs)');
        $questionnaire->setDescription(description: 'Merci Omar');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestepJump2', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationWithJumps2', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire10' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire10');
        $questionnaire->setTitle(title: 'Questionnaire non rattaché');
        $questionnaire->setDescription(description: 'J\'ai pas d\'amis hashtag foreveralone');
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration10', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaire11' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire11');
        $questionnaire->setTitle(title: 'Questionnaire Analyste');
        $questionnaire->setDescription(description: 'Je suis le questionnaire pour les analystes.');
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfiguration11', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireAdmin' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireAdmin');
        $questionnaire->setTitle(title: 'Questionnaire pour admin');
        $questionnaire->setDescription(description: 'Merci Jpec');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestep4', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationAdmin', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireGroup' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireForGroup');
        $questionnaire->setTitle(title: 'Questionnaire visible pour le group2');
        $questionnaire->setDescription(description: 'Questionnaire visible pour le group2');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestep5', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationGroup', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireLotChoices' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireLotChoices');
        $questionnaire->setTitle(title: 'Que choisir?');
        $questionnaire->setDescription(description: 'J\'ai vraiment beaucoup beaucoup de choix disponible pour mes questions');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnaireStepLotChoices', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationLotChoices', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireEvaluationIdf' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireEvaluationIdf');
        $questionnaire->setTitle(title: 'Questionnaire d\'étude d\'Ile de France');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationEvaluationIdf', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireExport' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireExport');
        $questionnaire->setTitle(title: 'Vote majo');
        $questionnaire->setDescription(description: 'Vote barjot');
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnaireStepExport', class: QuestionnaireStep::class));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationExport', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireFood' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireFood');
        $questionnaire->setTitle(title: 'Questionnaire food');
        $questionnaire->setDescription(description: 'Venez comme vous êtes');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestepFood1', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationFood', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireProjectWithOwner');
        $questionnaire->setTitle(title: 'Est-ce que les administrateurs de projet sont utiles?');
        $questionnaire->setDescription(description: 'Vraiment, je me demande');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnaireStepProjectWithOwner', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2019-09-11'));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationProjectWithOwner', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireProjectWithOwner2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireProjectWithOwner2');
        $questionnaire->setTitle(title: 'Questionnaire visible par un owner');
        $questionnaire->setDescription(description: 'je suis visible par un owner');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnaireStepProjectWithOwner2', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-11'));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationProjectWithOwner2', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'qAvecDesConditionsRequises' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'qAvecDesConditionsRequises');
        $questionnaire->setTitle(title: 'Votre condition requise favorite');
        $questionnaire->setDescription(description: 'J\'aime les conditions requises pour répondre à un questionnaire, mais laquelle préférez vous ?');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnairestep6', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationConditionRequise', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireAnonymous' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireAnonymous');
        $questionnaire->setTitle(title: 'Questionnaire avec participants anonyme');
        $questionnaire->setDescription(description: 'Questionnaire avec participants anonyme');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-11'));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'qNotifConfigAnonymousQuestionnaire', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireOwnerWithoutStep' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireOwnerWithoutStep');
        $questionnaire->setTitle(title: 'Questionnaire visible par un owner sans step');
        $questionnaire->setDescription(description: 'je suis visible par un owner');
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-11'));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationOwnerWithtoutStep', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireProjectOwnerAnonymous' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireProjectOwnerAnonymous');
        $questionnaire->setTitle(title: 'Questionnaire anonynyme owner');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'qStepOwnerAnonQuestionnaire', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-11'));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationOwnerAnonymous', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireOrga' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireOrga');
        $questionnaire->setTitle(title: 'Questionnaire owner orga');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'qStepOrga', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2022-09-11'));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationOrganization', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireOrgaWithoutStep' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireOrgaWithoutStep');
        $questionnaire->setTitle(title: 'Questionnaire owner orga non rattaché à une step');
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'ChristopheCassou', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2022-09-11'));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationOrganization2', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireJumps' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireJumps');
        $questionnaire->setTitle(title: 'Questionnaire pour tester les sauts conditionnels');
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2022-09-11'));
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'questionnaireNotificationConfigurationJumps', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'questionnaireEmailingCampaign' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaireEmailingCampaign');
        $questionnaire->setTitle(title: 'Questionnaire pour campagne emailing');
        $questionnaire->setStep(step: $fixtures->getReference(name: 'qStepEmailing', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setAcknowledgeReplies(acknowledgeReplies: 1);
        $questionnaire->setType(type: 'QUESTIONNAIRE');
        $questionnaire->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $questionnaire->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $questionnaire->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-04'));
    };
})();
