<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\SectionQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;

return (static function (): Generator {
    yield 'simplequestion1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1);
        $simpleQuestion->setTitle(title: 'Evaluez l\'importance de votre proposition');
        $simpleQuestion->setHelpText(helpText: 'Décrivez l\'importance de votre proposition avec un adjectif (ex: indispensable, souhaitable ...)');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setPrivate(private: true);
    };

    yield 'simplequestion2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 2);
        $simpleQuestion->setTitle(title: 'Êtes-vous satisfait que la ville de Paris soit candidate à l\'organisation des JO de 2024 ?');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestion3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 3);
        $simpleQuestion->setTitle(title: 'Evaluez le coût de votre proposition');
        $simpleQuestion->setSlug(slug: 'evaluez-le-cout-de-votre-proposition');
        $simpleQuestion->setHelpText(helpText: 'Décrivez dans les grandes lignes le budget de votre proposition');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 1);
    };

    yield 'simplequestion4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 4);
        $simpleQuestion->setTitle(title: 'Evaluez le coût de votre proposition');
        $simpleQuestion->setSlug(slug: 'evaluez-le-cout-de-votre-proposition-1');
        $simpleQuestion->setHelpText(helpText: 'Décrivez dans les grandes lignes le budget de votre proposition');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 1);
    };

    yield 'simplequestion5' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 5);
        $simpleQuestion->setTitle(title: 'Evaluez le coût de votre proposition');
        $simpleQuestion->setSlug(slug: 'evaluez-le-cout-de-votre-proposition-2');
        $simpleQuestion->setHelpText(helpText: 'Décrivez dans les grandes lignes le budget de votre proposition');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 2);
    };

    yield 'simplequestion6' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 6);
        $simpleQuestion->setTitle(title: 'Champ pas facultatif');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestion7' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 7);
        $simpleQuestion->setTitle(title: 'Champ facultatif');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestion8' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 8);
        $simpleQuestion->setTitle(title: 'Évaluer la proposition');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestion9' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 9);
        $simpleQuestion->setTitle(title: 'Donnez plus d\'informations sur l\'évaluation');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 1);
    };

    yield 'simplequestion10' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 10);
        $simpleQuestion->setTitle(title: 'Un peu d\'informations s\'il vous plaît !');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestion11' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 666);
        $simpleQuestion->setTitle(title: 'ça roule ?');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 1);
    };

    yield 'simplequestion12' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1313);
        $simpleQuestion->setTitle(title: 'Un nombre stp');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 9);
    };

    yield 'simplequestion13' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1314);
        $simpleQuestion->setTitle(title: 'Question simple?');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestion14' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1315);
        $simpleQuestion->setTitle(title: 'Je n\'ai pas de projet?');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestion15' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1316);
        $simpleQuestion->setTitle(title: 'Evaluez l\'importance de votre proposition');
        $simpleQuestion->setHelpText(helpText: 'Décrivez l\'importance de votre proposition avec un adjectif (ex: indispensable, souhaitable ...)');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setPrivate(private: true);
    };

    yield 'simplequestion16' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1317);
        $simpleQuestion->setTitle(title: 'Evaluez le coût de votre proposition');
        $simpleQuestion->setSlug(slug: 'evaluez-le-cout-de-votre-proposition');
        $simpleQuestion->setHelpText(helpText: 'Décrivez dans les grandes lignes le budget de votre proposition');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 1);
    };

    yield 'simplequestion17' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1318);
        $simpleQuestion->setTitle(title: 'Comment allez-vous ?');
        $simpleQuestion->setSlug(slug: 'comment-allez-vous');
        $simpleQuestion->setHelpText(helpText: 'Dites comment vous allez.');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 1);
    };

    yield 'simpleQuestionIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1329);
        $simpleQuestion->setTitle(title: 'Zone d’impact');
        $simpleQuestion->setHelpText(helpText: 'Vous avez la possibilité d\'indiquer le niveau d\'impact de votre projet : Votre département, votre commune, votre EPCI ou toute la Région d\'Île-de-France');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestionIdfGrandProjectPorteur1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1330);
        $simpleQuestion->setTitle(title: 'N° du dossier MesDémarches');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionIdfGrandProjet1', class: MultipleChoiceQuestion::class));
    };

    yield 'sQuestionIdfGrandProjectPorteur2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1331);
        $simpleQuestion->setTitle(title: 'Raison sociale du porteur de projet');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: false);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestionIdfGrandProjectInfo1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1332);
        $simpleQuestion->setTitle(title: 'Date prévisionnelle de début de projet');
        $simpleQuestion->setHelpText(helpText: 'Format accepté : JJ/MM/AAAA. Votre projet ne peut pas démarrer avant la date du 2 juillet 2020');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfGrandProjectInfo2', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfGrandProjectInfo2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1333);
        $simpleQuestion->setTitle(title: 'Date prévisionnelle de fin de projet');
        $simpleQuestion->setHelpText(helpText: 'Format accepté : JJ/MM/AAAA');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfGrandProjectInfo3', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfGrandProjectInfo3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1334);
        $simpleQuestion->setTitle(title: 'Montant total du projet');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: false);
        $simpleQuestion->setType(type: 9);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfGrandProjectInfo4', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfGrandProjectInfo4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1335);
        $simpleQuestion->setTitle(title: 'Montant de la subvention sollicitée');
        $simpleQuestion->setHelpText(helpText: 'Indiquez le montant global de subvention sollicité (prime écologique incluse)');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 9);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'sectionIdfPorteurGrandProjet', class: SectionQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationSiret1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1336);
        $simpleQuestion->setTitle(title: 'Numéro SIRET');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 11);
        $simpleQuestion->setDescription(description: '');
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret2', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationSiret2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1337);
        $simpleQuestion->setTitle(title: 'Raison sociale');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret3', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationSiret3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1338);
        $simpleQuestion->setTitle(title: 'Adresse du siège social');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 1);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret4', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationSiret4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1339);
        $simpleQuestion->setTitle(title: 'Prénom et Nom du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret5', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationSiret5' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1340);
        $simpleQuestion->setTitle(title: 'Qualité du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret1', class: MediaQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationRna1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1342);
        $simpleQuestion->setTitle(title: 'Numéro RNA (ou WALDEC pour les associations créées avant 2010)');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setDescription(description: '');
        $simpleQuestion->setType(type: 12);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna2', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationRna2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1343);
        $simpleQuestion->setTitle(title: 'Raison sociale');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna3', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationRna3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1344);
        $simpleQuestion->setTitle(title: 'Adresse du siège social');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 1);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna4', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationRna4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1345);
        $simpleQuestion->setTitle(title: 'Prénom et Nom du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna5', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationRna5' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1346);
        $simpleQuestion->setTitle(title: 'Qualité du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna1', class: MediaQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationNoRna1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1347);
        $simpleQuestion->setTitle(title: 'Raison sociale');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationNoRna2', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationNoRna2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1348);
        $simpleQuestion->setTitle(title: 'Adresse du siège social');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 1);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationNoRna3', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationNoRna3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1349);
        $simpleQuestion->setTitle(title: 'Prénom et Nom du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationNoRna4', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalAssociationNoRna4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1350);
        $simpleQuestion->setTitle(title: 'Qualité du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationNoRna1', class: MediaQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalEntreprise1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1351);
        $simpleQuestion->setTitle(title: 'Numéro SIRET');
        $simpleQuestion->setDescription(description: '');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 11);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise2', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalEntreprise2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1352);
        $simpleQuestion->setTitle(title: 'Raison sociale');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise3', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalEntreprise3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1353);
        $simpleQuestion->setTitle(title: 'Adresse du siège social');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: '');
        $simpleQuestion->setType(type: 1);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise4', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalEntreprise4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1354);
        $simpleQuestion->setTitle(title: 'Prénom & nom du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: '');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise5', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalEntreprise5' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1355);
        $simpleQuestion->setTitle(title: 'Qualité du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise1', class: MediaQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalEntreprise6' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1356);
        $simpleQuestion->setTitle(title: 'Chiffres d\'affaires comptable');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise4', class: MediaQuestion::class));
        $simpleQuestion->setHidden(hidden: true);
    };

    yield 'simplequestionIdfProjetLocalOrgPublic1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1357);
        $simpleQuestion->setTitle(title: 'Numéro SIRET');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: '');
        $simpleQuestion->setType(type: 11);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic2', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalOrgPublic2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1358);
        $simpleQuestion->setTitle(title: 'Raison sociale');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic3', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalOrgPublic3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1359);
        $simpleQuestion->setTitle(title: 'Adresse du siège social');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: 'Ces informations remontent automatiquement via l\'API d\'entreprise. Merci de vérifier que celles auxquelles vous avez accès correspondent bien à votre organisme. Dans le cas contraire, merci de vérifier et de saisir à nouveau votre numéro de SIRET. Celles que vous ne voyez pas ne sont accessibles qu\'aux personnes qui étudieront votre projet.');
        $simpleQuestion->setType(type: 1);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic4', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalOrgPublic4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1360);
        $simpleQuestion->setTitle(title: 'Prénom & nom du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: '');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic5', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalOrgPublic5' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1361);
        $simpleQuestion->setTitle(title: 'Qualité du représentant légal');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setHelpText(helpText: '');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalOrgPub1', class: MediaQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalInfo1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1362);
        $simpleQuestion->setTitle(title: 'Bénéfices environnementaux attendus pour les Franciliens');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: false);
        $simpleQuestion->setType(type: 1);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo2', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalInfo2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1363);
        $simpleQuestion->setTitle(title: 'Date prévisionnelle de début de projet');
        $simpleQuestion->setHelpText(helpText: 'Format accepté : JJ/MM/AAAA. Votre projet ne peut pas démarrer avant la date du 2 juillet 2020');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo3', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalInfo3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1364);
        $simpleQuestion->setTitle(title: 'Date prévisionnelle de fin de projet');
        $simpleQuestion->setHelpText(helpText: 'Format accepté : JJ/MM/AAAA');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo4', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalInfo4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1365);
        $simpleQuestion->setTitle(title: 'Montant de la subvention sollicitée');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: false);
        $simpleQuestion->setType(type: 9);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo5', class: SimpleQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalInfo5' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1366);
        $simpleQuestion->setTitle(title: 'Montant total du projet');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: false);
        $simpleQuestion->setType(type: 9);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocal1', class: MediaQuestion::class));
    };

    yield 'simplequestionIdfProjetLocalInfo6' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1367);
        $simpleQuestion->setTitle(title: 'Justificatif des dépenses estimées');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: true);
        $simpleQuestion->setType(type: 1);
        $simpleQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'sectionIdfPorteurProjectLocal', class: SectionQuestion::class));
    };

    yield 'simplequestionIdfEval1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1380);
        $simpleQuestion->setTitle(title: 'Observations éventuelles sur les critères de base');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 1);
    };

    yield 'simplequestionIdfEval2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1381);
        $simpleQuestion->setTitle(title: 'Une idée du coût ?');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 9);
    };

    yield 'simplequestionIdfEval7' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1382);
        $simpleQuestion->setTitle(title: '6 x 7 ?');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 9);
    };

    yield 'simplequestionIdfEval8' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1383);
        $simpleQuestion->setTitle(title: '3 x 4 ?');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 9);
    };

    yield 'simplequestion18' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1384);
        $simpleQuestion->setTitle(title: 'Donnez une fourchette de coût');
        $simpleQuestion->setHelpText(helpText: 'Compris entre 1000 et 10000€');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setType(type: 9);
        $simpleQuestion->setIsRangeBetween(isRangeBetween: true);
        $simpleQuestion->setRangeMin(rangeMin: 1000);
        $simpleQuestion->setRangeMax(rangeMax: 10000);
    };

    yield 'majorityDecisionWeeb' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1385);
        $simpleQuestion->setTitle(title: 'Comment trouvez vous le jeu de weeb Genshin Impact ?');
        $simpleQuestion->setRequired(required: false);
        $simpleQuestion->setPrivate(private: false);
        $simpleQuestion->setType(type: 13);
    };

    yield 'majorityDecision1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1386);
        $simpleQuestion->setTitle(title: 'Décision majoritaire');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setPrivate(private: false);
        $simpleQuestion->setType(type: 13);
    };

    yield 'simplequestionFood1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1387);
        $simpleQuestion->setTitle(title: 'Ton plat favoris ?');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 0);
    };

    yield 'simplequestionFood2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1388);
        $simpleQuestion->setTitle(title: 'Ton dessert favoris ?');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 1);
    };

    yield 'simplequestionFood3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1389);
        $simpleQuestion->setTitle(title: 'Ton entrée favorite ?');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 2);
    };

    yield 'simplequestionFood4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1390);
        $simpleQuestion->setTitle(title: 'Ton record de chamallow dans la bouche ?');
        $simpleQuestion->setRequired(required: true);
        $simpleQuestion->setType(type: 9);
    };

    yield 'simpleQuestionBP3Idf1' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1391);
        $simpleQuestion->setTitle(title: 'No Mes Démarches');
        $simpleQuestion->setType(type: 9);
    };

    yield 'simpleQuestionBP3Idf2' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1392);
        $simpleQuestion->setTitle(title: 'No IRIS');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionBP3Idf3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1393);
        $simpleQuestion->setTitle(title: 'Raison sociale');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setRequired(required: true);
    };

    yield 'simpleQuestionBP3Idf4' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1394);
        $simpleQuestion->setTitle(title: 'Ligne adr 1 - Demandeur');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionBP3Idf5' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1395);
        $simpleQuestion->setTitle(title: 'Ligne adr 2 - Demandeur');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionBP3Idf6' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1396);
        $simpleQuestion->setTitle(title: 'Ligne adr 3 - Demandeur');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionBP3Idf7' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1397);
        $simpleQuestion->setTitle(title: 'Ligne adr 4 - Demandeur');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionBP3Idf8' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1398);
        $simpleQuestion->setTitle(title: 'Ligne adr code postal - Demandeur');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionBP3Idf9' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1399);
        $simpleQuestion->setTitle(title: 'Ligne adr localité - Demandeur');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionBP3Idf10' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1400);
        $simpleQuestion->setTitle(title: 'Type de porteur de projet');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionBP3Idf11' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1401);
        $simpleQuestion->setTitle(title: 'Quel est l\'age du capitaine');
        $simpleQuestion->setType(type: 9);
    };

    yield 'simpleQuestionQuestionnaireConditionRequise' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1402);
        $simpleQuestion->setTitle(title: 'Autres conditions requise (séparer par une ,)');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionAnonymousQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1403);
        $simpleQuestion->setTitle(title: 'Comment ça va ?');
        $simpleQuestion->setType(type: 0);
    };

    yield 'simpleQuestionOwnerAnonymousQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1404);
        $simpleQuestion->setTitle(title: 'Comment ça va ?');
        $simpleQuestion->setType(type: 0);
    };

    yield 'questionJump3' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1405);
        $simpleQuestion->setTitle(title: 'Q3');
        $simpleQuestion->setType(type: 0);
        $simpleQuestion->setTemporaryId(temporaryId: 'a2bce3ce-0524-4884-a03a-4a9acea60dfe');
    };

    yield 'simpleQuestionEmailingCampaign' => static function (PlatformFixtures $fixtures): Generator {
        $simpleQuestion = new SimpleQuestion();

        yield $simpleQuestion;
        $simpleQuestion->setId(id: 1406);
        $simpleQuestion->setTitle(title: 'Quelle est le meilleur moment pour une campagne emailing ?');
        $simpleQuestion->setType(type: 0);
    };
})();
