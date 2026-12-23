<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Category;
use Capco\AppBundle\Entity\Media;

return (static function (): Generator {
    yield 'MediaProject1' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media1');
        $media->setBinaryContentPath(binaryContentPath: 'project-1.jpg');
        $media->setName(name: 'Titre du média 1');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference1.jpg');
    };

    yield 'MediaProject2' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media2');
        $media->setBinaryContentPath(binaryContentPath: 'project-2.jpg');
        $media->setName(name: 'Titre du média 2');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference2.jpg');
    };

    yield 'MediaProject3' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media3');
        $media->setBinaryContentPath(binaryContentPath: 'project-3.jpg');
        $media->setName(name: 'Titre du média 3');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference3.jpg');
    };

    yield 'MediaProject4' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-project4');
        $media->setBinaryContentPath(binaryContentPath: 'project-4.jpg');
        $media->setName(name: 'Titre du média 4');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference4.jpg');
    };

    yield 'MediaProjectImageVideo' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media4');
        $media->setBinaryContentPath(binaryContentPath: 'project-image-video.jpg');
        $media->setName(name: 'Project image video');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference5.jpg');
    };

    yield 'MediaIdea1' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media5');
        $media->setBinaryContentPath(binaryContentPath: 'idea-1.jpg');
        $media->setName(name: 'Titre du média idée 1');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference6.jpg');
    };

    yield 'MediaIdea2' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media6');
        $media->setBinaryContentPath(binaryContentPath: 'idea-2.jpg');
        $media->setName(name: 'Titre du média idée 2');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference7.jpg');
    };

    yield 'ProfilePicSfavot' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media7');
        $media->setBinaryContentPath(binaryContentPath: 'user/sfavot.jpg');
        $media->setName(name: 'Suzanne Favot');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference8.jpg');
    };

    yield 'ProfilePicLaurent' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media8');
        $media->setBinaryContentPath(binaryContentPath: 'user/lbrunet.jpg');
        $media->setName(name: 'Laurent Brunet');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference9.jpg');
    };

    yield 'AnalysisPictureIdfGenshinImpactOmar' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-analysis-idf-omar');
        $media->setBinaryContentPath(binaryContentPath: 'user/sfavot.jpg');
        $media->setName(name: 'Genshin Impact analysis attachment');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'analysis-idf-genshin-impact-omar.jpg');
    };

    yield 'ProfilePicXavier' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media9');
        $media->setBinaryContentPath(binaryContentPath: 'user/xlacot.jpg');
        $media->setName(name: 'Xavier Lacot');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference10.jpg');
    };

    yield 'ProfilePicSpyl' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media10');
        $media->setBinaryContentPath(binaryContentPath: 'user/spyl.png');
        $media->setName(name: 'Spyl');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference11.jpg');
    };

    yield 'ProfilePicWelcomattic' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media11');
        $media->setBinaryContentPath(binaryContentPath: 'user/welcomattic.jpg');
        $media->setName(name: 'Welcomattic');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference12.jpg');
    };

    yield 'Logo' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media12');
        $media->setBinaryContentPath(binaryContentPath: 'logo.png');
        $media->setName(name: 'Logo');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReferenceForLogo.png');
    };

    yield 'Header' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media13');
        $media->setBinaryContentPath(binaryContentPath: 'header.jpg');
        $media->setName(name: 'Header');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference14.jpg');
    };

    yield 'Picto' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media14');
        $media->setBinaryContentPath(binaryContentPath: 'picto.png');
        $media->setName(name: 'Picto');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference15.png');
    };

    yield 'MediaFlickr' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media15');
        $media->setBinaryContentPath(binaryContentPath: 'social/flickr.png');
        $media->setName(name: 'Flickr');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference16.png');
    };

    yield 'MediaFacebook' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media16');
        $media->setBinaryContentPath(binaryContentPath: 'social/facebook.png');
        $media->setName(name: 'Facebook');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference17.png');
    };

    yield 'MediaGooglePlus' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media17');
        $media->setBinaryContentPath(binaryContentPath: 'social/google_plus.png');
        $media->setName(name: 'Google');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference18.png');
    };

    yield 'MediaLinkedIn' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media18');
        $media->setBinaryContentPath(binaryContentPath: 'social/linkedIn.png');
        $media->setName(name: 'LinkedIn');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference19.png');
    };

    yield 'MediaRSS' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media19');
        $media->setBinaryContentPath(binaryContentPath: 'social/rss.png');
        $media->setName(name: 'RSS');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference20.png');
    };

    yield 'MediaX' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media20');
        $media->setBinaryContentPath(binaryContentPath: 'social/x.png');
        $media->setName(name: 'X');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference21.png');
    };

    yield 'MediaCapcoSite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media21');
        $media->setBinaryContentPath(binaryContentPath: 'social/capco.png');
        $media->setName(name: 'Capco');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference22.png');
    };

    yield 'MediaAvatar' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media22');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'Avatar');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference23.jpg');
    };

    yield 'MediaVotesBar' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media23');
        $media->setBinaryContentPath(binaryContentPath: 'votes_bar_image.png');
        $media->setName(name: 'Image de la barre de votes');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference24.png');
    };

    yield 'MediaInstagram' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media25');
        $media->setBinaryContentPath(binaryContentPath: 'social/instagram.png');
        $media->setName(name: 'Instagram');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference25.png');
    };

    yield 'MediaFilePdf' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media24');
        $media->setBinaryContentPath(binaryContentPath: 'small_pdf.pdf');
        $media->setName(name: 'Small PDF');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference26.pdf');
    };

    yield 'MediaProject5' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-project5');
        $media->setBinaryContentPath(binaryContentPath: 'project-1.jpg');
        $media->setName(name: 'Titre du média');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference27.png');
    };

    yield 'MediaProject6' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-project6');
        $media->setBinaryContentPath(binaryContentPath: 'project-2.jpg');
        $media->setName(name: 'Titre du média');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference28.png');
    };

    yield 'MediaProject7' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-project7');
        $media->setBinaryContentPath(binaryContentPath: 'project-3.jpg');
        $media->setName(name: 'Titre du média');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference29.jpg');
    };

    yield 'gymnase' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'gymnase');
        $media->setBinaryContentPath(binaryContentPath: 'gymnase.jpg');
        $media->setName(name: 'Gymnase');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'gymnase.jpg');
    };

    yield 'ProposalFormGymnase' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProposalFormGymnase');
        $media->setBinaryContentPath(binaryContentPath: 'gymnase.jpg');
        $media->setName(name: 'ProposalFormGymnase');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'ProposalFormGymnase.jpg');
    };

    yield 'MediaAgriculture' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-agriculture');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-agriculture.svg');
        $media->setName(name: 'Media Agriculture');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference30.svg');
    };

    yield 'MediaAttractivite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-attractivite');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-attractivite.svg');
        $media->setName(name: 'Media Attractivité');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference31.svg');
    };

    yield 'MediaPMR' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-pmr');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-pmr.svg');
        $media->setName(name: 'Media PMR');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference32.svg');
    };

    yield 'MediaCulture' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-culture');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-culture.svg');
        $media->setName(name: 'Media Culture');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference33.svg');
    };

    yield 'MediaEnvironnement' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-environnement');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-environnement.svg');
        $media->setName(name: 'Media Environnement');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference34.svg');
    };

    yield 'MediaJeunesse' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-jeunesse');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-jeunesse.svg');
        $media->setName(name: 'Media Jeunesse');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference35.svg');
    };

    yield 'MediaMobilite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-mobilite');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-mobilite.svg');
        $media->setName(name: 'Media Mobilité');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference36.svg');
    };

    yield 'MediaProprete' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-proprete');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-proprete.svg');
        $media->setName(name: 'Media Propreté');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference37.svg');
    };

    yield 'MediaQualiteDeVie' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-qualite-de-vie');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-qualite-de-vie.svg');
        $media->setName(name: 'Media Qualité De Vie');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference38.svg');
    };

    yield 'MediaSolidarite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-solidarite');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-solidarite.svg');
        $media->setName(name: 'MediaSolidarite');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference39.svg');
    };

    yield 'MediaSecurite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-securite');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-securite.svg');
        $media->setName(name: 'Media Securité');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference40.svg');
    };

    yield 'MediaScolarite' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-scolarite');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-scolarite.svg');
        $media->setName(name: 'Media Scolarité');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference41.svg');
    };

    yield 'MediaSport' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-sport');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-sport.svg');
        $media->setName(name: 'Media Sport');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference42.svg');
    };

    yield 'MediaSante' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-sante');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-sante.svg');
        $media->setName(name: 'Media Santé');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference43.svg');
    };

    yield 'MediaUrbanisme' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-urbanisme');
        $media->setBinaryContentPath(binaryContentPath: 'categoryImage/media-urbanisme.svg');
        $media->setName(name: 'Media Urbanisme');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference44.svg');
    };

    yield 'MediaProjectCorona' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-project-corona');
        $media->setBinaryContentPath(binaryContentPath: 'project-corona.png');
        $media->setName(name: 'Titre du média 1');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference45.jpg');
    };

    yield 'ProfilePicVincent' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicVincent');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'ProfilePicVincent');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference46.jpg');
    };

    yield 'ProfilePicAgui' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicAgui');
        $media->setBinaryContentPath(binaryContentPath: 'user/agui.png');
        $media->setName(name: 'ProfilePicAgui');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference47.jpg');
    };

    yield 'ProfilePicOmar' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicOmar');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'ProfilePicOmar');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference48.jpg');
    };

    yield 'ProfilePicTheo' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicTheo');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'ProfilePicTheo');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference49.jpg');
    };

    yield 'ProfilePicJpec' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicJpec');
        $media->setBinaryContentPath(binaryContentPath: 'user/jpec.jpeg');
        $media->setName(name: 'ProfilePicJpec');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference50.jpg');
    };

    yield 'ProfilePicMickael' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicMickael');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'ProfilePicMickael');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference51.jpg');
    };

    yield 'ProfilePicIan' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicIan');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'ProfilePicIan');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference52.jpg');
    };

    yield 'ProfilePicMaxQA' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicMaxQA');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'ProfilePicMaxQA');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference53.jpg');
    };

    yield 'ProfilePicJean' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicJean');
        $media->setBinaryContentPath(binaryContentPath: 'user/jean.png');
        $media->setName(name: 'ProfilePicJean');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference54.jpg');
    };

    yield 'ProfilePicMaxiDev' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicMaxiDev');
        $media->setBinaryContentPath(binaryContentPath: 'user/maxidev.jpg');
        $media->setName(name: 'ProfilePicMaxiDev');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference55.jpg');
    };

    yield 'ProfilePicBellenger' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicBellenger');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'ProfilePicBellenger');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference56.jpg');
    };

    yield 'ProfilePicKiroule' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicKiroule');
        $media->setBinaryContentPath(binaryContentPath: 'default_avatar.jpg');
        $media->setName(name: 'ProfilePicKiroule');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference57.jpg');
    };

    yield 'EventAwaiting' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'eventAwaiting');
        $media->setBinaryContentPath(binaryContentPath: 'project-3.jpg');
        $media->setName(name: 'EventAwaiting');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference3.jpg');
    };

    yield 'MediaProjectFood' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'media-project-food');
        $media->setBinaryContentPath(binaryContentPath: 'project-food.jpg');
        $media->setName(name: 'Media Food');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'providerReference58.jpg');
    };

    yield 'ProfilePicBobMarley' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicBobMarley');
        $media->setBinaryContentPath(binaryContentPath: 'bob-marley.jpg');
        $media->setName(name: 'ProfileBobMarley');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'bob-marley.jpg');
    };

    yield 'ProfilePicLaurentAlexandre' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicLaurentAlexandre');
        $media->setBinaryContentPath(binaryContentPath: 'laurent-alexandre.png');
        $media->setName(name: 'ProfileLaurentAlexandre');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'laurent-alexandre.png');
    };

    yield 'imageCafe' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'imageCafe');
        $media->setBinaryContentPath(binaryContentPath: 'cafe.png');
        $media->setName(name: 'imageCafe');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'cafe.png');
    };

    yield 'imageCafetier' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'imageCafetier');
        $media->setBinaryContentPath(binaryContentPath: 'cafetier.png');
        $media->setName(name: 'imageCafetier');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'cafetier.png');
    };

    yield 'imageCereale' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'imageCereale');
        $media->setBinaryContentPath(binaryContentPath: 'cereale.png');
        $media->setName(name: 'imageCereale');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'cereale.png');
    };

    yield 'imageOculus' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'imageOculus');
        $media->setBinaryContentPath(binaryContentPath: 'oculus.jpg');
        $media->setName(name: 'imageOculus');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'oculus.jpg');
    };

    yield 'imageConfinement' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'imageConfinement');
        $media->setBinaryContentPath(binaryContentPath: 'confinement.jpg');
        $media->setName(name: 'imageConfinement');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'confinement.jpg');
    };

    yield 'imageCannabis' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'imageCannabis');
        $media->setBinaryContentPath(binaryContentPath: 'cannabis.jpg');
        $media->setName(name: 'imageCannabis');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'cannabis.jpg');
    };

    yield 'imageArchived' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'imageArchived');
        $media->setBinaryContentPath(binaryContentPath: 'archived.jpeg');
        $media->setName(name: 'imageArchived');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'archived.jpeg');
    };

    yield 'importedCsvProposals' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'importedCsvProposals');
        $media->setBinaryContentPath(binaryContentPath: 'proposals_idf_bp3.csv');
        $media->setName(name: 'proposalToImport');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'proposals_idf_bp3.csv');
    };

    yield 'importedCsvProposalsBadLengths' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'importedCsvProposalsBadLengths');
        $media->setBinaryContentPath(binaryContentPath: 'proposals_idf_bp3_invalid_text_lengths.csv');
        $media->setName(name: 'proposalToImportWithInvalidTextLengths');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'proposals_idf_bp3_invalid_text_lengths.csv');
    };

    yield 'ProfilePicVMD' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicVMD');
        $media->setBinaryContentPath(binaryContentPath: 'user/vmd.jpg');
        $media->setName(name: 'ProfilePicVMD');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'vmd.jpg');
    };

    yield 'ProfilePicCassou' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'ProfilePicCassou');
        $media->setBinaryContentPath(binaryContentPath: 'user/cassou.jpg');
        $media->setName(name: 'ProfilePicCassou');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'cassou.jpg');
    };

    yield 'GiecLogo' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'GiecLogo');
        $media->setBinaryContentPath(binaryContentPath: 'organisation/giec_small.png');
        $media->setName(name: 'GiecLogo');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'giec.jpg');
    };

    yield 'WarmingStripes' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'WarmingStripes');
        $media->setBinaryContentPath(binaryContentPath: 'organisation/warmingstripes.png');
        $media->setName(name: 'WarmingStripes');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'warmingstripes.jpg');
    };

    yield 'IlesDeNantes' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'IlesDeNantes');
        $media->setBinaryContentPath(binaryContentPath: 'district/ile_de_nantes.jpeg');
        $media->setName(name: 'IlesDeNantes');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'ile_de_nantes.jpeg');
    };

    yield 'UserTypeCitizen' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'user-type-citizen');
        $media->setBinaryContentPath(binaryContentPath: 'user_type/citizen_kane.jpeg');
        $media->setName(name: 'CitizenKane');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'citizen_kane.jpeg');
    };

    yield 'UserTypeBusiness' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'user-type-business');
        $media->setBinaryContentPath(binaryContentPath: 'user_type/abba_money.jpg');
        $media->setName(name: 'AbbaMoney');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'abba_money.jpg');
    };

    yield 'UserTypeNonprofit' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'user-type-nonprofit');
        $media->setBinaryContentPath(binaryContentPath: 'user_type/nonprofit.jpg');
        $media->setName(name: 'Nonprofit');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'nonprofit.jpg');
    };

    yield 'UserTypeInstitution' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'user-type-institution');
        $media->setBinaryContentPath(binaryContentPath: 'user_type/institution.jpg');
        $media->setName(name: 'Institution');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'institution.jpg');
    };

    yield 'UserTypeActivist' => static function (PlatformFixtures $fixtures): Generator {
        $media = new Media();

        yield $media;
        $media->setId(id: 'user-type-activist');
        $media->setBinaryContentPath(binaryContentPath: 'user_type/militantes.jpg');
        $media->setName(name: 'Militantes');
        $media->setCategory(category: $fixtures->getReference(name: 'MediaCategory1', class: Category::class));
        $media->setProviderReference(providerReference: 'militantes.jpg');
    };
})();
