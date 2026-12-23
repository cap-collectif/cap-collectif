<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;

return (static function (): Generator {
    yield 'mediaquestion1' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setTitle(title: 'Documents');
        $mediaQuestion->setId(id: 11);
        $mediaQuestion->setHelpText(helpText: '5 fichiers max');
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setPrivate(private: false);
    };

    yield 'mediaquestion2' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setTitle(title: 'Bilans');
        $mediaQuestion->setId(id: 12);
        $mediaQuestion->setHelpText(helpText: '5 fichiers max');
        $mediaQuestion->setRequired(required: false);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setPrivate(private: false);
    };

    yield 'mediaquestion3' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setTitle(title: 'Documents');
        $mediaQuestion->setId(id: 110);
        $mediaQuestion->setHelpText(helpText: '5 fichiers max');
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setPrivate(private: false);
    };

    yield 'mediaquestion4' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setTitle(title: 'Bilans');
        $mediaQuestion->setId(id: 120);
        $mediaQuestion->setHelpText(helpText: '5 fichiers max');
        $mediaQuestion->setRequired(required: false);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setPrivate(private: false);
    };

    yield 'mediaquestionIdfProjetLocal1' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 121);
        $mediaQuestion->setTitle(title: 'Plan de financement');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setDescription(description: 'Téléchargez le plan de financement à remplir, remplissez-le et joignez-le à votre dossier.');
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo6', class: SimpleQuestion::class));
        $mediaQuestion->setHidden(hidden: false);
    };

    yield 'mediaquestionIdfProjetLocalAssociationSiret1' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 122);
        $mediaQuestion->setTitle(title: 'Avis de situation SIREN');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setHelpText(helpText: '');
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret2', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalAssociationSiret2' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 123);
        $mediaQuestion->setTitle(title: 'Composition du conseil d\'administration et du bureau');
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setHidden(hidden: true);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret3', class: MediaQuestion::class));
    };

    yield 'mediaquestionIdfProjetLocalAssociationSiret3' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 125);
        $mediaQuestion->setTitle(title: 'Statuts en vigueur datés et signés');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret4', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalAssociationSiret4' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 126);
        $mediaQuestion->setTitle(title: 'RIB au nom de la raison sociale et à l\'adresse du siège social');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret5', class: MediaQuestion::class));
    };

    yield 'mediaquestionIdfProjetLocalAssociationSiret5' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 127);
        $mediaQuestion->setTitle(title: 'Charte régionale des valeurs de la République et de la laïcité signée par le représentant légal');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setDescription(description: 'Téléchargez la <a href="#">charte</a>, signez-la et joignez-la à votre dossier.');
        $mediaQuestion->setType(type: 7);
    };

    yield 'mediaquestionIdfProjetLocalAssociationRna1' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 128);
        $mediaQuestion->setTitle(title: 'Composition du conseil d\'administration et du bureau');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setHelpText(helpText: '');
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna2', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalAssociationRna2' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 129);
        $mediaQuestion->setTitle(title: 'Récépissé de la déclaration en préfecture (greffe des associations)');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna3', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalAssociationRna3' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 130);
        $mediaQuestion->setTitle(title: 'RIB au nom de la raison sociale et à l\'adresse du siège social');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna4', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: false);
    };

    yield 'mediaquestionIdfProjetLocalAssociationRna4' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 131);
        $mediaQuestion->setTitle(title: 'Statuts en vigueur datés et signés');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna5', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalAssociationRna5' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 132);
        $mediaQuestion->setTitle(title: 'Charte régionale des valeurs de la République et de la laïcité signée par le représentant légal');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setDescription(description: 'Téléchargez la <a href="#">charte</a>, signez-la et joignez-la à votre dossier.');
    };

    yield 'mediaquestionIdfProjetLocalAssociationNoRna1' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 133);
        $mediaQuestion->setTitle(title: 'RIB au nom de la raison sociale et à l\'adresse du siège social');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationNoRna2', class: MediaQuestion::class));
    };

    yield 'mediaquestionIdfProjetLocalAssociationNoRna2' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 135);
        $mediaQuestion->setTitle(title: 'Charte régionale des valeurs de la République et de la laïcité signée par le représentant légal');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setDescription(description: 'Téléchargez la <a href="#">charte</a>, signez-la et joignez-la à votre dossier.');
    };

    yield 'mediaquestionIdfProjetLocalEntreprise1' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 136);
        $mediaQuestion->setTitle(title: 'Avis de situation SIREN');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise2', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalEntreprise2' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 137);
        $mediaQuestion->setTitle(title: 'Attestation de régularité fiscale de moins de 3 mois');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise3', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalEntreprise3' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 138);
        $mediaQuestion->setTitle(title: 'Attestation de régularité sociale de moins de 3 mois');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise6', class: SimpleQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalEntreprise4' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 139);
        $mediaQuestion->setTitle(title: 'Extrait KBIS');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise5', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalEntreprise5' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 140);
        $mediaQuestion->setTitle(title: 'RIB au nom de la raison sociale et à l\'adresse du siège social');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise6', class: MediaQuestion::class));
    };

    yield 'mediaquestionIdfProjetLocalEntreprise6' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 141);
        $mediaQuestion->setTitle(title: 'Charte régionale des valeurs de la République et de la laïcité signée par le représentant légal');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setDescription(description: 'Téléchargez la <a href="#">charte</a>, signez-la et joignez-la à votre dossier.');
    };

    yield 'mediaquestionIdfProjetLocalOrgPub1' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 142);
        $mediaQuestion->setTitle(title: 'Avis de situation SIREN');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
        $mediaQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalOrgPub2', class: MediaQuestion::class));
        $mediaQuestion->setHidden(hidden: true);
    };

    yield 'mediaquestionIdfProjetLocalOrgPub2' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 143);
        $mediaQuestion->setTitle(title: 'RIB au nom de la raison sociale et à l\'adresse du siège social');
        $mediaQuestion->setPrivate(private: true);
        $mediaQuestion->setRequired(required: true);
        $mediaQuestion->setType(type: 7);
    };

    yield 'mediaquestionIdfQuestionnaireEvaluation' => static function (PlatformFixtures $fixtures): Generator {
        $mediaQuestion = new MediaQuestion();

        yield $mediaQuestion;
        $mediaQuestion->setId(id: 144);
        $mediaQuestion->setTitle(title: 'Mettez vos plus belles photos de Genshin Impact');
        $mediaQuestion->setRequired(required: false);
        $mediaQuestion->setType(type: 7);
    };
})();
