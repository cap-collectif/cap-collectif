<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Category;
use Capco\AppBundle\Entity\Media;

return (static function (): Generator {
    yield 'Logo' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'logo.png');
        $media->setName(name: 'Logo');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'Header' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'header_prod.jpg');
        $media->setName(name: 'Header');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'picto' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'picto.png');
        $media->setName(name: 'Picto');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaFlickr' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/flickr.png');
        $media->setName(name: 'Flickr');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaFacebook' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/facebook.png');
        $media->setName(name: 'Facebook');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaGooglePlus' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/google_plus.png');
        $media->setName(name: 'Google');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaLinkedIn' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/linkedIn.png');
        $media->setName(name: 'LinkedIn');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaRSS' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/rss.png');
        $media->setName(name: 'RSS');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaX' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/x.png');
        $media->setName(name: 'X');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaYoutube' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/youtube.png');
        $media->setName(name: 'Youtube');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaCapcoSite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/capco.png');
        $media->setName(name: 'Capco');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaInstagram' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'social/instagram.png');
        $media->setName(name: 'Instagram');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaVotesBar' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'votes_bar_image.png');
        $media->setName(name: 'Image de la barre de votes');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaProject1' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'project-1.jpg');
        $media->setName(name: 'Titre du média');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaProject2' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'project-2.jpg');
        $media->setName(name: 'Titre du média');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaProject3' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'project-3.jpg');
        $media->setName(name: 'Titre du média');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
    };

    yield 'MediaAgriculture' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-agriculture.svg');
        $media->setName(name: 'Media Agriculture');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference30.svg');
    };

    yield 'MediaAttractivite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-attractivite.svg');
        $media->setName(name: 'Media Attractivité');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference31.svg');
    };

    yield 'MediaPMR' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-pmr.svg');
        $media->setName(name: 'Media PMR');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference32.svg');
    };

    yield 'MediaCulture' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-culture.svg');
        $media->setName(name: 'Media Culture');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference33.svg');
    };

    yield 'MediaEnvironnement' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-environnement.svg');
        $media->setName(name: 'Media Environnement');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference34.svg');
    };

    yield 'MediaJeunesse' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-jeunesse.svg');
        $media->setName(name: 'Media Jeunesse');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference35.svg');
    };

    yield 'MediaMobilite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-mobilite.svg');
        $media->setName(name: 'Media Mobilité');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference36.svg');
    };

    yield 'MediaProprete' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-proprete.svg');
        $media->setName(name: 'Media Propreté');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference37.svg');
    };

    yield 'MediaQualiteDeVie' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-qualite-de-vie.svg');
        $media->setName(name: 'Media Qualité De Vie');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference38.svg');
    };

    yield 'MediaSolidarite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-solidarite.svg');
        $media->setName(name: 'MediaSolidarite');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference39.svg');
    };

    yield 'MediaSecurite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-securite.svg');
        $media->setName(name: 'Media Securité');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference40.svg');
    };

    yield 'MediaScolarite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-scolarite.svg');
        $media->setName(name: 'Media Scolarité');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference41.svg');
    };

    yield 'MediaSport' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-sport.svg');
        $media->setName(name: 'Media Sport');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference42.svg');
    };

    yield 'MediaSante' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-sante.svg');
        $media->setName(name: 'Media Santé');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference43.svg');
    };

    yield 'MediaUrbanisme' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-urbanisme.svg');
        $media->setName(name: 'Media Urbanisme');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference44.svg');
    };
})();
