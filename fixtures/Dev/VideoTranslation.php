<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\VideoTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'video1Fr' => static function (PlatformFixtures $fixtures): Generator {
        $videoTranslation = new VideoTranslation();

        yield $videoTranslation;
        $videoTranslation->setTitle(title: 'Croissance innovation, disruption');
        $videoTranslation->setBody(body: 'Vidéo 1');
        $videoTranslation->setLocale(locale: 'fr-FR');
        $videoTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'video1', class: TranslatableInterface::class));
    };

    yield 'video2Fr' => static function (PlatformFixtures $fixtures): Generator {
        $videoTranslation = new VideoTranslation();

        yield $videoTranslation;
        $videoTranslation->setTitle(title: 'Stratégie technologique de l\'Etat et services publics');
        $videoTranslation->setBody(body: 'Vidéo 2');
        $videoTranslation->setLocale(locale: 'fr-FR');
        $videoTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'video2', class: TranslatableInterface::class));
    };

    yield 'video3Fr' => static function (PlatformFixtures $fixtures): Generator {
        $videoTranslation = new VideoTranslation();

        yield $videoTranslation;
        $videoTranslation->setTitle(title: 'Star Wars 5 est le meilleur film ever qu\'est ce que vous allez répondre à ça oui j\'écris beaucoup pour avoir un titre sur plusieurs lignes');
        $videoTranslation->setBody(body: 'Video 3');
        $videoTranslation->setLocale(locale: 'fr-FR');
        $videoTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'video3', class: TranslatableInterface::class));
    };

    yield 'video4Fr' => static function (PlatformFixtures $fixtures): Generator {
        $videoTranslation = new VideoTranslation();

        yield $videoTranslation;
        $videoTranslation->setTitle(title: 'Croissance innovation, disruption');
        $videoTranslation->setBody(body: 'Video 4');
        $videoTranslation->setLocale(locale: 'fr-FR');
        $videoTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'video4', class: TranslatableInterface::class));
    };

    yield 'video5Fr' => static function (PlatformFixtures $fixtures): Generator {
        $videoTranslation = new VideoTranslation();

        yield $videoTranslation;
        $videoTranslation->setTitle(title: 'Stratégie technologique de l\'Etat et services publics');
        $videoTranslation->setBody(body: 'Video 5');
        $videoTranslation->setLocale(locale: 'fr-FR');
        $videoTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'video5', class: TranslatableInterface::class));
    };

    yield 'video6Fr' => static function (PlatformFixtures $fixtures): Generator {
        $videoTranslation = new VideoTranslation();

        yield $videoTranslation;
        $videoTranslation->setLocale(locale: 'fr-FR');
        $videoTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'video6', class: TranslatableInterface::class));
        $videoTranslation->setTitle(title: 'Non classé');
        $videoTranslation->setBody(body: 'Video 6');
    };
})();
