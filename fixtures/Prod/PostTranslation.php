<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\PostTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'post1Fr' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post1', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Exemple d’article');
        $postTranslation->setAbstract(abstract: $fixtures->faker->text(150));
        $postTranslation->setBody(body: '<p><text(1500)></p><br><p><text(1500)></p>');
    };

    yield 'post1En' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post1', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Article example');
        $postTranslation->setAbstract(abstract: $fixtures->faker->text(150));
        $postTranslation->setBody(body: '<p><text(1500)></p><br><p><text(1500)></p>');
    };
})();
