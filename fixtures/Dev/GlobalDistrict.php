<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Styles\BackgroundStyle;
use Capco\AppBundle\Entity\Styles\BorderStyle;

return (static function (): Generator {
    yield 'globalDistrict1' => static function (PlatformFixtures $fixtures): Generator {
        $globalDistrict = new GlobalDistrict();

        yield $globalDistrict;
        $globalDistrict->setId(id: 'globalDistrict1');
        $globalDistrict->setDisplayedOnMap(displayedOnMap: true);
        $globalDistrict->setBorder(border: $fixtures->getReference(name: 'borderStyle1', class: BorderStyle::class));
        $globalDistrict->setBackground(background: $fixtures->getReference(name: 'backgroundStyle1', class: BackgroundStyle::class));
    };

    yield 'globalDistrict2' => static function (PlatformFixtures $fixtures): Generator {
        $globalDistrict = new GlobalDistrict();

        yield $globalDistrict;
        $globalDistrict->setId(id: 'globalDistrict2');
        $globalDistrict->setDisplayedOnMap(displayedOnMap: true);
        $globalDistrict->setBorder(border: $fixtures->getReference(name: 'borderStyle1', class: BorderStyle::class));
        $globalDistrict->setBackground(background: $fixtures->getReference(name: 'backgroundStyle1', class: BackgroundStyle::class));
    };

    yield 'globalDistrict3' => static function (PlatformFixtures $fixtures): Generator {
        $globalDistrict = new GlobalDistrict();

        yield $globalDistrict;
        $globalDistrict->setId(id: 'globalDistrict3');
        $globalDistrict->setDisplayedOnMap(displayedOnMap: true);
        $globalDistrict->setBorder(border: $fixtures->getReference(name: 'borderStyle1', class: BorderStyle::class));
        $globalDistrict->setBackground(background: $fixtures->getReference(name: 'backgroundStyle1', class: BackgroundStyle::class));
    };

    yield 'globalDistrict4' => static function (PlatformFixtures $fixtures): Generator {
        $globalDistrict = new GlobalDistrict();

        yield $globalDistrict;
        $globalDistrict->setId(id: 'globalDistrict4');
        $globalDistrict->setDisplayedOnMap(displayedOnMap: true);
        $globalDistrict->setBorder(border: $fixtures->getReference(name: 'borderStyle1', class: BorderStyle::class));
        $globalDistrict->setBackground(background: $fixtures->getReference(name: 'backgroundStyle1', class: BackgroundStyle::class));
        $globalDistrict->setCover(cover: $fixtures->getReference(name: 'IlesDeNantes', class: Media::class));
    };

    yield 'globalDistrict5' => static function (PlatformFixtures $fixtures): Generator {
        $globalDistrict = new GlobalDistrict();

        yield $globalDistrict;
        $globalDistrict->setId(id: 'globalDistrict5');
        $globalDistrict->setDisplayedOnMap(displayedOnMap: true);
        $globalDistrict->setBorder(border: $fixtures->getReference(name: 'borderStyle1', class: BorderStyle::class));
        $globalDistrict->setBackground(background: $fixtures->getReference(name: 'backgroundStyle1', class: BackgroundStyle::class));
    };

    yield 'globalDistrict6' => static function (PlatformFixtures $fixtures): Generator {
        $globalDistrict = new GlobalDistrict();

        yield $globalDistrict;
        $globalDistrict->setId(id: 'globalDistrict6');
        $globalDistrict->setDisplayedOnMap(displayedOnMap: true);
        $globalDistrict->setBorder(border: $fixtures->getReference(name: 'borderStyle1', class: BorderStyle::class));
        $globalDistrict->setBackground(background: $fixtures->getReference(name: 'backgroundStyle1', class: BackgroundStyle::class));
    };

    yield 'globalDistrict7' => static function (PlatformFixtures $fixtures): Generator {
        $globalDistrict = new GlobalDistrict();

        yield $globalDistrict;
        $globalDistrict->setId(id: 'globalDistrict7');
        $globalDistrict->setDisplayedOnMap(displayedOnMap: true);
        $globalDistrict->setBorder(border: $fixtures->getReference(name: 'borderStyle1', class: BorderStyle::class));
        $globalDistrict->setBackground(background: $fixtures->getReference(name: 'backgroundStyle1', class: BackgroundStyle::class));
    };
})();
