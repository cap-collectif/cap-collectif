<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\PageTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'page1fr' => static function (PlatformFixtures $fixtures): Generator {
        $pageTranslation = new PageTranslation();

        yield $pageTranslation;
        $pageTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'page1', class: TranslatableInterface::class));
        $pageTranslation->setTitle(title: 'FAQ FR');
        $pageTranslation->setSlug(slug: 'faq');
        $pageTranslation->setBody(body: 'Insert Long Text here');
        $pageTranslation->setLocale(locale: 'fr-FR');
        $pageTranslation->setMetaDescription(metaDescription: 'Meta description');
    };

    yield 'page1en' => static function (PlatformFixtures $fixtures): Generator {
        $pageTranslation = new PageTranslation();

        yield $pageTranslation;
        $pageTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'page1', class: TranslatableInterface::class));
        $pageTranslation->setTitle(title: 'FAQ EN');
        $pageTranslation->setSlug(slug: 'faq-en');
        $pageTranslation->setBody(body: 'any questions ?');
        $pageTranslation->setLocale(locale: 'en-GB');
        $pageTranslation->setMetaDescription(metaDescription: 'Meta description');
    };

    yield 'page2fr' => static function (PlatformFixtures $fixtures): Generator {
        $pageTranslation = new PageTranslation();

        yield $pageTranslation;
        $pageTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'page2', class: TranslatableInterface::class));
        $pageTranslation->setTitle(title: 'Comment ça marche ?');
        $pageTranslation->setBody(body: 'Insert Long Text here');
        $pageTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'page2en' => static function (PlatformFixtures $fixtures): Generator {
        $pageTranslation = new PageTranslation();

        yield $pageTranslation;
        $pageTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'page2', class: TranslatableInterface::class));
        $pageTranslation->setTitle(title: 'How it works');
        $pageTranslation->setSlug(slug: 'how-it-works');
        $pageTranslation->setBody(body: 'I don\'t know');
        $pageTranslation->setLocale(locale: 'en-GB');
    };
})();
