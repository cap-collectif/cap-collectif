<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ContactForm\ContactFormTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'ContactFormTranslation1' => static function (PlatformFixtures $fixtures): Generator {
        $contactFormTranslation = new ContactFormTranslation();

        yield $contactFormTranslation;
        $contactFormTranslation->setId(id: 'contactFormTranslation1');
        $contactFormTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'ContactForm1', class: TranslatableInterface::class));
        $contactFormTranslation->setLocale(locale: 'fr-FR');
        $contactFormTranslation->setTitle(title: 'Contact form 1');
        $contactFormTranslation->setBody(body: '<p>This is a contact form body</p>');
        $contactFormTranslation->setSlug(slug: 'contact-form-2');
        $contactFormTranslation->setConfidentiality(confidentiality: 'Confidentiality');
    };

    yield 'ContactFormTranslation2' => static function (PlatformFixtures $fixtures): Generator {
        $contactFormTranslation = new ContactFormTranslation();

        yield $contactFormTranslation;
        $contactFormTranslation->setId(id: 'contactFormTranslation2');
        $contactFormTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'ContactForm2', class: TranslatableInterface::class));
        $contactFormTranslation->setLocale(locale: 'fr-FR');
        $contactFormTranslation->setTitle(title: 'Contact form 2');
        $contactFormTranslation->setBody(body: '<p>This is another contact form body</p>');
        $contactFormTranslation->setSlug(slug: 'contact-form-2');
        $contactFormTranslation->setConfidentiality(confidentiality: 'On vend vos données !');
    };

    yield 'ContactFormTranslation3' => static function (PlatformFixtures $fixtures): Generator {
        $contactFormTranslation = new ContactFormTranslation();

        yield $contactFormTranslation;
        $contactFormTranslation->setId(id: 'contactFormTranslation3');
        $contactFormTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'ContactForm3', class: TranslatableInterface::class));
        $contactFormTranslation->setLocale(locale: 'fr-FR');
        $contactFormTranslation->setTitle(title: 'Formulaire de contact avec confidentiality null');
        $contactFormTranslation->setBody(body: '<p></p>');
    };
})();
