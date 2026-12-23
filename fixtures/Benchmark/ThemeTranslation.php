<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ThemeTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'theme1fr' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme1', class: TranslatableInterface::class));
        $themeTranslation->setLocale(locale: 'fr-FR');
        $themeTranslation->setTitle(title: 'Theme 1');
        $themeTranslation->setSlug(slug: 'theme-1');
        $themeTranslation->setTeaser(teaser: $fixtures->faker->sentence(3));
        $themeTranslation->setBody(body: $fixtures->faker->text(1000));
    };

    yield 'theme2fr' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme2', class: TranslatableInterface::class));
        $themeTranslation->setLocale(locale: 'fr-FR');
        $themeTranslation->setTitle(title: 'Theme 2');
        $themeTranslation->setSlug(slug: 'theme-2');
        $themeTranslation->setTeaser(teaser: $fixtures->faker->sentence(3));
        $themeTranslation->setBody(body: $fixtures->faker->text(1000));
    };

    yield 'theme1en' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme1', class: TranslatableInterface::class));
        $themeTranslation->setLocale(locale: 'en-GB');
        $themeTranslation->setTitle(title: 'Theme 1 in english');
        $themeTranslation->setSlug(slug: 'theme-1-en');
        $themeTranslation->setTeaser(teaser: $fixtures->faker->sentence(3));
        $themeTranslation->setBody(body: $fixtures->faker->text(1000));
    };

    yield 'theme2en' => static function (PlatformFixtures $fixtures): Generator {
        $themeTranslation = new ThemeTranslation();

        yield $themeTranslation;
        $themeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'theme2', class: TranslatableInterface::class));
        $themeTranslation->setLocale(locale: 'en-GB');
        $themeTranslation->setSlug(slug: 'theme-2-en');
        $themeTranslation->setTitle(title: 'Theme 2 in english');
        $themeTranslation->setTeaser(teaser: $fixtures->faker->sentence(3));
        $themeTranslation->setBody(body: $fixtures->faker->text(1000));
    };
})();
