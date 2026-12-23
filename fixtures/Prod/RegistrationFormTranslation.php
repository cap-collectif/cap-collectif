<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\RegistrationFormTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'registrationFormFR' => static function (PlatformFixtures $fixtures): Generator {
        $registrationFormTranslation = new RegistrationFormTranslation();

        yield $registrationFormTranslation;
        $registrationFormTranslation->setId(id: 'registrationFormFR');
        $registrationFormTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'registrationForm', class: TranslatableInterface::class));
        $registrationFormTranslation->setLocale(locale: 'fr-FR');
        $registrationFormTranslation->setBottomText(bottomText: '');
        $registrationFormTranslation->setTopText(topText: '');
    };
})();
