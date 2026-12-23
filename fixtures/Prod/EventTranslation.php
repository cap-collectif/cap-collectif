<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\EventTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'event1_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event1', class: TranslatableInterface::class));
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTitle(title: 'Exemple d’événement');
        $eventTranslation->setBody(body: '<p> Ceci est le détail de l’événement</p>');
    };
})();
