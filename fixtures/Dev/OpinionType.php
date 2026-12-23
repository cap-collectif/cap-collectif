<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\OpinionType;

return (static function (): Generator {
    yield 'opinionType1' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType1');
        $opinionType->setTitle(title: 'Le problème constaté');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'red');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setVotesHelpText(votesHelpText: 'Bon vote');
        $opinionType->setVotesThreshold(votesThreshold: 5);
        $opinionType->setVotesThresholdHelpText(votesThresholdHelpText: 'La seuil à atteindre est toujours de 5 votes');
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'all', class: Consultation::class));
    };

    yield 'opinionType2' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType2');
        $opinionType->setTitle(title: 'Les causes');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'all', class: Consultation::class));
    };

    yield 'opinionType3' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType3');
        $opinionType->setTitle(title: 'Les enjeux');
        $opinionType->setPosition(position: 3);
        $opinionType->setColor(color: 'bluedark');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'all', class: Consultation::class));
    };

    yield 'opinionType4' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType4');
        $opinionType->setTitle(title: 'Les solutions');
        $opinionType->setPosition(position: 4);
        $opinionType->setColor(color: 'green');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'all', class: Consultation::class));
    };

    yield 'opinionType5bis' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType5bis');
        $opinionType->setTitle(title: 'Titre Ier');
        $opinionType->setSubtitle(subtitle: 'La circulation des données et du savoir');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'blue');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setVersionable(versionable: false);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
    };

    yield 'opinionType5ter' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType5ter');
        $opinionType->setTitle(title: 'Chapitre Ier');
        $opinionType->setSubtitle(subtitle: 'Économie de la donnée');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'blue');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setVersionable(versionable: false);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinionType->setParent(parent: $fixtures->getReference(name: 'opinionType5bis', class: OpinionType::class));
    };

    yield 'opinionType5' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType5');
        $opinionType->setTitle(title: 'Section 1');
        $opinionType->setSubtitle(subtitle: 'Ouverture des données publiques');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'blue');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setVotesHelpText(votesHelpText: 'Bon votes à tous');
        $opinionType->setVotesThreshold(votesThreshold: 5);
        $opinionType->setVotesThresholdHelpText(votesThresholdHelpText: 'La seuil à atteindre est toujours de 5 votes');
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinionType->setParent(parent: $fixtures->getReference(name: 'opinionType5ter', class: OpinionType::class));
        $opinionType->setLinkable(linkable: true);
    };

    yield 'opinionType6' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType6');
        $opinionType->setTitle(title: 'Sous-partie 1');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setLinkable(linkable: true);
        $opinionType->setVotesHelpText(votesHelpText: 'Il faut voter en cliquant sur les boutons');
        $opinionType->setVotesThreshold(votesThreshold: 5);
        $opinionType->setVotesThresholdHelpText(votesThresholdHelpText: 'La seuil à atteindre est toujours de 5 votes');
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinionType->setParent(parent: $fixtures->getReference(name: 'opinionType5', class: OpinionType::class));
        $opinionType->setSourceable(sourceable: true);
    };

    yield 'opinionType7' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType7');
        $opinionType->setTitle(title: 'Sous-partie 2');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'red');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setLinkable(linkable: true);
        $opinionType->setVotesHelpText(votesHelpText: 'Bon courage pour le votes');
        $opinionType->setVotesThreshold(votesThreshold: 5);
        $opinionType->setVotesThresholdHelpText(votesThresholdHelpText: 'La seuil à atteindre est toujours de 5 votes');
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinionType->setParent(parent: $fixtures->getReference(name: 'opinionType5', class: OpinionType::class));
        $opinionType->setSourceable(sourceable: true);
    };

    yield 'opinionType8' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType8');
        $opinionType->setTitle(title: 'Le problème constaté');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'red');
        $opinionType->setIsEnabled(isEnabled: 0);
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setVotesHelpText(votesHelpText: 'Bon courage pour le votes');
        $opinionType->setVotesThreshold(votesThreshold: 5);
        $opinionType->setSourceable(sourceable: true);
        $opinionType->setVotesThresholdHelpText(votesThresholdHelpText: 'La seuil à atteindre est toujours de 5 votes');
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
    };

    yield 'opinionType9' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType9');
        $opinionType->setTitle(title: 'Les causes');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
    };

    yield 'opinionType10' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType10');
        $opinionType->setTitle(title: 'Les enjeux');
        $opinionType->setPosition(position: 3);
        $opinionType->setColor(color: 'bluedark');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'default', class: Consultation::class));
    };

    yield 'opinionType11' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType11');
        $opinionType->setTitle(title: 'Le problème constaté');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'red');
        $opinionType->setIsEnabled(isEnabled: 0);
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setVotesHelpText(votesHelpText: 'Bon vote à tous');
        $opinionType->setVotesThreshold(votesThreshold: 5);
        $opinionType->setVotesThresholdHelpText(votesThresholdHelpText: 'La seuil à atteindre est toujours de 5 votes');
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'simple', class: Consultation::class));
    };

    yield 'opinionType12' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType12');
        $opinionType->setTitle(title: 'Les causes');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'simple', class: Consultation::class));
    };

    yield 'opinionType13' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType13');
        $opinionType->setTitle(title: 'Les causes');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'causes', class: Consultation::class));
    };

    foreach (range(start: 17, end: 27) as $i) {
        yield 'opinionType' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinionType = new OpinionType();

            yield $opinionType;
            $opinionType->setId(id: 'opinionType' . $i);
            $opinionType->setTitle(title: 'Test' . $i);
            $opinionType->setPosition(position: 2);
            $opinionType->setColor(color: 'orange');
            $opinionType->setDefaultFilter(defaultFilter: 'votes');
            $opinionType->setIsEnabled(isEnabled: true);
            $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
            $opinionType->setParent(parent: $fixtures->getReference(name: 'opinionType5ter', class: OpinionType::class));
        };
    }

    yield 'opinionType28' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType28');
        $opinionType->setTitle(title: 'Titre II');
        $opinionType->setSubtitle(subtitle: 'La protection dans la société numérique');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'blue');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setVersionable(versionable: false);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
    };

    yield 'opinionType28ter' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType28ter');
        $opinionType->setTitle(title: 'Chapitre Ier');
        $opinionType->setSubtitle(subtitle: 'Le numérique');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'red');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setVersionable(versionable: false);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinionType->setParent(parent: $fixtures->getReference(name: 'opinionType28', class: OpinionType::class));
    };

    yield 'opinionType29' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType29');
        $opinionType->setTitle(title: 'Titre III');
        $opinionType->setSubtitle(subtitle: 'L\'accès au numérique');
        $opinionType->setPosition(position: 3);
        $opinionType->setColor(color: 'blue');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setVersionable(versionable: false);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
    };

    yield 'opinionType29ter' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType29ter');
        $opinionType->setTitle(title: 'Chapitre Ier');
        $opinionType->setSubtitle(subtitle: 'Encore le numérique');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'green');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setVersionable(versionable: false);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'PJL', class: Consultation::class));
        $opinionType->setParent(parent: $fixtures->getReference(name: 'opinionType29', class: OpinionType::class));
    };

    yield 'opinionTypeEndless' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeEndless');
        $opinionType->setTitle(title: 'Première section');
        $opinionType->setSubtitle(subtitle: 'Encore un sous titre');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'green');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'endless', class: Consultation::class));
    };

    yield 'opinionType1stIn1stMultiConsultation' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType1stIn1stMultiConsultation');
        $opinionType->setTitle(title: 'Première section dans la première consultation');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: '1stConsultationMultiConsultationStep', class: Consultation::class));
    };

    yield 'opinionType2ndIn1stMultiConsultation' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType2ndIn1stMultiConsultation');
        $opinionType->setTitle(title: 'Deuxième section dans la première consultation');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: '1stConsultationMultiConsultationStep', class: Consultation::class));
    };

    yield 'opinionType1stIn2ndMultiConsultation' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType1stIn2ndMultiConsultation');
        $opinionType->setTitle(title: 'Première section dans la deuxième consultation');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: '2ndConsultationMultiConsultationStep', class: Consultation::class));
    };

    yield 'opinionTyp2ndIn2ndMultiConsultation' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTyp2ndIn2ndMultiConsultation');
        $opinionType->setTitle(title: 'Deuxième section dans la deuxième consultation');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: '2ndConsultationMultiConsultationStep', class: Consultation::class));
    };

    yield 'opinionTypePrivate' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypePrivate');
        $opinionType->setTitle(title: 'La section');
        $opinionType->setSubtitle(subtitle: 'Le sous-titre');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'red');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setSourceable(sourceable: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'private', class: Consultation::class));
    };

    yield 'opinionTypeCustomAccess' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeCustomAccess');
        $opinionType->setTitle(title: 'La section d\'assaut');
        $opinionType->setSubtitle(subtitle: 'cette incroyable joke');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'yellow');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setSourceable(sourceable: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'customAccess', class: Consultation::class));
    };

    yield 'opinionTypeManyOptions' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeManyOptions');
        $opinionType->setTitle(title: 'Opinion type avec beaucoup d\'options');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'consultationWithManyOpinions', class: Consultation::class));
    };

    yield 'opinionTypeFirstInMultiForExport' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeFirstInMultiForExport');
        $opinionType->setTitle(title: 'Première section dans la première consultation');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'multiConsult1', class: Consultation::class));
    };

    yield 'opinionTypeSecondInMultiForExport' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeSecondInMultiForExport');
        $opinionType->setTitle(title: 'Deuxième section dans la première consultation');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'multiConsult2', class: Consultation::class));
    };

    yield 'opinionTypeFirstInConsultationWithProjectOwner' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeFirstInPo');
        $opinionType->setTitle(title: 'Première section');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'consultationProjectWithOwner', class: Consultation::class));
    };

    yield 'opinionTypeSecondInConsultationWithProjectOwner' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeSecondInPo');
        $opinionType->setTitle(title: 'Deuxième section');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'consultationProjectWithOwner', class: Consultation::class));
    };

    yield 'opinionTypeEmailingTypo' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeEmailingTypo');
        $opinionType->setTitle(title: 'Typo');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setSourceable(sourceable: true);
        $opinionType->setVersionable(versionable: true);
        $opinionType->setLinkable(linkable: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'consultationEmailing', class: Consultation::class));
    };

    yield 'opinionTypeEmailingLebowski' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionTypeEmailingLebowski');
        $opinionType->setTitle(title: 'The Big Lebowski');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'blue');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'consultationEmailing', class: Consultation::class));
    };
})();
