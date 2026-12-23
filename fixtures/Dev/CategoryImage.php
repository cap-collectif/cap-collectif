<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\CategoryImage;
use Capco\AppBundle\Entity\Media;

return (static function (): Generator {
    yield 'CategoryImage1' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage1');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaAgriculture', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage2' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage2');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaAttractivite', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage3' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage3');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaPMR', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage4' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage4');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaCulture', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage5' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage5');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaEnvironnement', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage6' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage6');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaJeunesse', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage7' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage7');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaMobilite', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage8' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage8');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaProprete', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage9' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage9');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaQualiteDeVie', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage10' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage10');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaSolidarite', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage11' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage11');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaSecurite', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage12' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'school');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaScolarite', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage13' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage13');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaSport', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage14' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'CategoryImage14');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaSante', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage15' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'categoryImage15');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'MediaUrbanisme', class: Media::class));
        $categoryImage->setIsDefault(isDefault: true);
    };

    yield 'CategoryImage16' => static function (PlatformFixtures $fixtures): Generator {
        $categoryImage = new CategoryImage();

        yield $categoryImage;
        $categoryImage->setId(id: 'categoryImage16');
        $categoryImage->setImage(image: $fixtures->getReference(name: 'ProposalFormGymnase', class: Media::class));
    };
})();
