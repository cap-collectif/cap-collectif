<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\District\DistrictTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'globalDistrictTranslation1' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'globalDistrict1', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setId(id: 'globalDistrictTranslation1');
        $districtTranslation->setName(name: 'Premier Quartier');
        $districtTranslation->setSlug(slug: 'premier-quartier');
        $districtTranslation->setTitleOnMap(titleOnMap: '1er');
        $districtTranslation->setDescription(description: 'Ainsi les derniers seront les premiers, et les premiers seront les derniers, car il y a beaucoup d\'appelés, mais peu d\'élus.');
    };

    yield 'globalDistrictTranslation1En' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'globalDistrict1', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'en-GB');
        $districtTranslation->setId(id: 'globalDistrictTranslation1En');
        $districtTranslation->setName(name: 'First District');
        $districtTranslation->setSlug(slug: 'first-district');
        $districtTranslation->setTitleOnMap(titleOnMap: '1st');
        $districtTranslation->setDescription(description: 'So the last shall be first, and the first last: for many be called, but few chosen.');
    };

    yield 'globalDistrictTranslation2' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'globalDistrict2', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setId(id: 'globalDistrictTranslation2');
        $districtTranslation->setName(name: 'Deuxième Quartier');
        $districtTranslation->setSlug(slug: 'deuxieme-quartier');
        $districtTranslation->setTitleOnMap(titleOnMap: '2ième');
    };

    yield 'globalDistrictTranslation3' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'globalDistrict3', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setId(id: 'globalDistrictTranslation3');
        $districtTranslation->setName(name: 'Centre ville');
        $districtTranslation->setSlug(slug: 'centre-ville');
        $districtTranslation->setTitleOnMap(titleOnMap: 'Centre');
    };

    yield 'globalDistrictTranslation4' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'globalDistrict4', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setId(id: 'globalDistrictTranslation4');
        $districtTranslation->setName(name: 'Îles de Nantes');
        $districtTranslation->setSlug(slug: 'iles-de-nantes');
        $districtTranslation->setTitleOnMap(titleOnMap: 'Îles');
    };

    yield 'globalDistrictTranslation5' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'globalDistrict5', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setId(id: 'globalDistrictTranslation5');
        $districtTranslation->setName(name: 'Hauts pavés Saint-Félix');
        $districtTranslation->setSlug(slug: 'hauts-paves-saint-felix');
        $districtTranslation->setTitleOnMap(titleOnMap: 'St Félix');
    };

    yield 'globalDistrictTranslation6' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'globalDistrict6', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setId(id: 'globalDistrictTranslation6');
        $districtTranslation->setName(name: 'Malakoff Saint-Donation');
        $districtTranslation->setSlug(slug: 'malakoff-saint-donation');
        $districtTranslation->setTitleOnMap(titleOnMap: 'Malakoff');
    };

    yield 'globalDistrictTranslation7' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'globalDistrict7', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setId(id: 'globalDistrictTranslation7');
        $districtTranslation->setName(name: 'Dervallières Zola');
        $districtTranslation->setSlug(slug: 'dervallieres-zola');
        $districtTranslation->setTitleOnMap(titleOnMap: 'Dervallières');
    };

    yield 'proposalDistrict1' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setId(id: 'district1');
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district1', class: TranslatableInterface::class));
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Beauregard');
        $districtTranslation->setSlug(slug: 'beauregard');
    };

    yield 'proposalDistrict2' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district2', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict2');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Nord Saint-Martin');
        $districtTranslation->setSlug(slug: 'nord-saint-martin');
    };

    yield 'proposalDistrict3' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district3', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict3');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Maurepas Patton');
        $districtTranslation->setSlug(slug: 'maurepas-patton');
    };

    yield 'proposalDistrict4' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district4', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict4');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Beaulieu');
        $districtTranslation->setSlug(slug: 'beaulieu');
    };

    yield 'proposalDistrict5' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district5', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict5');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'La Touche');
        $districtTranslation->setSlug(slug: 'la-touche');
    };

    yield 'proposalDistrict6' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district6', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict6');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Centre');
        $districtTranslation->setSlug(slug: 'centre');
    };

    yield 'proposalDistrict7' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district7', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict7');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Saint Hélier');
        $districtTranslation->setSlug(slug: 'saint-helier');
    };

    yield 'proposalDistrict8' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district8', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict8');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Sud Gare');
        $districtTranslation->setSlug(slug: 'sud-gare');
    };

    yield 'proposalDistrict9' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district9', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict9');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Poterie');
        $districtTranslation->setSlug(slug: 'poterie');
    };

    yield 'proposalDistrict10' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district10', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict10');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Le Blosne');
        $districtTranslation->setSlug(slug: 'le-blosne');
    };

    yield 'proposalDistrict11' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district11', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict11');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Brequigny');
        $districtTranslation->setSlug(slug: 'brequigny');
    };

    yield 'proposalDistrict12' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district12', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict12');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Cleunay');
        $districtTranslation->setSlug(slug: 'cleunay');
    };

    yield 'proposalDistrict13' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district13', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict13');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Rennes');
        $districtTranslation->setSlug(slug: 'rennes');
    };

    yield 'proposalDistrict14' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district14', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict14');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Toute la région');
        $districtTranslation->setSlug(slug: 'toute-la-region');
    };

    yield 'proposalDistrict15' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district15', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict15');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Quartier 2');
        $districtTranslation->setSlug(slug: 'quartier-2');
    };

    yield 'proposalDistrict16' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'district16', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrict16');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Quartier 3');
        $districtTranslation->setSlug(slug: 'quartier-3');
    };

    yield 'proposalDistrictIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'districtIdf1', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictIdf1');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Toute la région');
        $districtTranslation->setSlug(slug: 'toute-la-region-2');
    };

    yield 'proposalDistrictIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'districtIdf2', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictIdf2');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Val de marne (94)');
        $districtTranslation->setSlug(slug: 'val-de-marne-94');
    };

    yield 'proposalDistrictIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'districtIdf3', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictIdf3');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Toute la région (IDF BP3)');
        $districtTranslation->setSlug(slug: 'toute-la-region-idf-bp3');
    };

    yield 'proposalDistrictIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'districtIdf4', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictIdf4');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Val de marne (94) (IDF BP3)');
        $districtTranslation->setSlug(slug: 'val-de-marne-94-idf-bp3');
    };

    yield 'proposalDistrictParis1' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris1', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis1');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 1ière arrondissement');
        $districtTranslation->setSlug(slug: 'paris-1iere-arrondissement');
    };

    yield 'proposalDistrictParis1En' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris1', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis1En');
        $districtTranslation->setLocale(locale: 'en-EN');
        $districtTranslation->setName(name: 'Paris - 1st arrondissement');
        $districtTranslation->setSlug(slug: 'paris-1st-arrondissement');
    };

    yield 'proposalDistrictParis2' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris2', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis2');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 2nd arrondissement');
        $districtTranslation->setSlug(slug: 'paris-2nd-arrondissement');
    };

    yield 'proposalDistrictParis3' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris3', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis3');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 3ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-3ieme-arrondissement');
    };

    yield 'proposalDistrictParis4' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris4', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis4');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 4ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-4ieme-arrondissement');
    };

    yield 'proposalDistrictParis5' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris5', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis5');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 5ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-5ieme-arrondissement');
    };

    yield 'proposalDistrictParis6' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris6', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis6');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 6ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-6ieme-arrondissement');
    };

    yield 'proposalDistrictParis7' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris7', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis7');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 7ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-7ieme-arrondissement');
    };

    yield 'proposalDistrictParis8' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris8', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis8');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 8ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-8ieme-arrondissement');
    };

    yield 'proposalDistrictParis9' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris9', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'parproposalDistrictParis9is9');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 9ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-9ieme-arrondissement');
    };

    yield 'proposalDistrictParis10' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris10', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis10');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 10ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-10ieme-arrondissement');
    };

    yield 'proposalDistrictParis11' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris11', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis11');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 11ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-11ieme-arrondissement');
    };

    yield 'proposalDistrictParis12' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris12', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis12');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 12ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-12ieme-arrondissement');
    };

    yield 'proposalDistrictParis13' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris13', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis13');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 13ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-13ieme-arrondissement');
    };

    yield 'proposalDistrictParis14' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris14', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis14');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 14ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-14ieme-arrondissement');
    };

    yield 'proposalDistrictParis15' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris15', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis15');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 15ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-15ieme-arrondissement');
    };

    yield 'proposalDistrictParis16' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris16', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis16');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 16ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-16ieme-arrondissement');
    };

    yield 'proposalDistrictParis17' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris17', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis17');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 17ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-17ieme-arrondissement');
    };

    yield 'proposalDistrictParis18' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris18', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis18');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 18ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-18ieme-arrondissement');
    };

    yield 'proposalDistrictParis19' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris19', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis19');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 19ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-19ieme-arrondissement');
    };

    yield 'proposalDistrictParis20' => static function (PlatformFixtures $fixtures): Generator {
        $districtTranslation = new DistrictTranslation();

        yield $districtTranslation;
        $districtTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'paris20', class: TranslatableInterface::class));
        $districtTranslation->setId(id: 'proposalDistrictParis20');
        $districtTranslation->setLocale(locale: 'fr-FR');
        $districtTranslation->setName(name: 'Paris - 20ième arrondissement');
        $districtTranslation->setSlug(slug: 'paris-20ieme-arrondissement');
    };
})();
