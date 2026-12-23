<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\EventTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield 'event' . $i . '_fr' => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $eventTranslation = new EventTranslation();

            yield $eventTranslation;
            $eventTranslation->setLocale(locale: 'fr-FR');
            $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event' . $i, class: TranslatableInterface::class));
            $eventTranslation->setId(id: 'event' . $i . '_fr');
            $eventTranslation->setTitle(title: $fixtures->faker->text(20));
            $eventTranslation->setSlug(slug: 'event' . $i);
            $eventTranslation->setBody(body: $fixtures->faker->text(300));
        };
    }
})();
