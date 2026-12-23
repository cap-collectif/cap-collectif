<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\District\DistrictTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'district1Translation1FR' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district1', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Premier Quartier');
        $districtTranslation->setSlug(slug: 'premier-quartier');
    };

    yield 'district1Translation1En' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district1', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'en-GB');
        $districtTranslation->setName(name: 'First District');
        $districtTranslation->setSlug(slug: 'first-district');
    };

    yield 'district2Translation2FR' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district2', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Deuxième Quartier');
        $districtTranslation->setSlug(slug: 'deuxieme-quartier');
    };

    yield 'district2Translation2EN' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district2', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'en-GB');
        $districtTranslation->setName(name: 'Second District');
        $districtTranslation->setSlug(slug: 'second-district');
    };
})();
