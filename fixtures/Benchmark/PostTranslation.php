<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\PostTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield 'postannexeFr' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'fr-FR');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postannexe' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Autre news');
            $postTranslation->setSlug(slug: 'postannexelol-' . $i . '-fr');
            $postTranslation->setBody(body: $fixtures->faker->text(300));
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'postannexeEn' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'en-GB');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postannexe' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Another news');
            $postTranslation->setSlug(slug: 'postannexelol-' . $i . '-en');
            $postTranslation->setBody(body: $fixtures->faker->text(300));
        };
    }
})();
