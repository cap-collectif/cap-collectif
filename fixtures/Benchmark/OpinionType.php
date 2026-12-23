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
        $opinionType->setSlug(slug: 'le-probleme-constate');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'red');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setVotesHelpText(votesHelpText: $fixtures->faker->text(200));
        $opinionType->setVotesThreshold(votesThreshold: 5);
        $opinionType->setVotesThresholdHelpText(votesThresholdHelpText: $fixtures->faker->text(200));
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'typeDefault', class: Consultation::class));
    };

    yield 'opinionType2' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType2');
        $opinionType->setTitle(title: 'Les causes');
        $opinionType->setSlug(slug: 'les-causes');
        $opinionType->setPosition(position: 2);
        $opinionType->setColor(color: 'orange');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'typeDefault', class: Consultation::class));
    };

    yield 'opinionType3' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType3');
        $opinionType->setTitle(title: 'Les enjeux');
        $opinionType->setSlug(slug: 'les-enjeux');
        $opinionType->setPosition(position: 3);
        $opinionType->setColor(color: 'bluedark');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'typeDefault', class: Consultation::class));
    };

    yield 'opinionType4' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType4');
        $opinionType->setTitle(title: 'Les solutions');
        $opinionType->setSlug(slug: 'les-solutions');
        $opinionType->setPosition(position: 4);
        $opinionType->setColor(color: 'green');
        $opinionType->setDefaultFilter(defaultFilter: 'votes');
        $opinionType->setIsEnabled(isEnabled: true);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'typeDefault', class: Consultation::class));
    };

    yield 'opinionType5' => static function (PlatformFixtures $fixtures): Generator {
        $opinionType = new OpinionType();

        yield $opinionType;
        $opinionType->setId(id: 'opinionType5');
        $opinionType->setTitle(title: 'Titre Ier');
        $opinionType->setSlug(slug: 'titre-ier');
        $opinionType->setSubtitle(subtitle: 'La circulation des données et du savoir');
        $opinionType->setPosition(position: 1);
        $opinionType->setColor(color: 'blue');
        $opinionType->setDefaultFilter(defaultFilter: 'positions');
        $opinionType->setIsEnabled(isEnabled: false);
        $opinionType->setVersionable(versionable: false);
        $opinionType->setSourceable(sourceable: false);
        $opinionType->setConsultation(consultation: $fixtures->getReference(name: 'typeDefault', class: Consultation::class));
    };
})();
