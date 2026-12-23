<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Model\TranslatableInterface;
use Capco\UserBundle\Entity\UserTypeTranslation;

return (static function (): Generator {
    yield 'UserType7Fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType7', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Citoyen');
    };
})();
