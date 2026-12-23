<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ContactForm\ContactFormTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'ContactFormTranslation1' => static function (PlatformFixtures $fixtures): Generator {
        $contactFormTranslation = new ContactFormTranslation();

        yield $contactFormTranslation;
        $contactFormTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'ContactForm1', class: TranslatableInterface::class));
        $contactFormTranslation->setLocale(locale: 'fr-FR');
        $contactFormTranslation->setTitle(title: 'Formulaire de contact');
        $contactFormTranslation->setBody(body: '<p></p>');
    };
})();
