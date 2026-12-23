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
        $registrationFormTranslation->setBottomText(bottomText: '<p>Les informations recueillies font l’objet d’un traitement informatique destiné au fonctionnement de la plateforme contributive. Le [nom du propriétaire] est l’unique destinataire de ces données. Conformément à la loi « informatique et libertés » du 6 janvier 1978 modifiée en 2004, vous bénéficiez d’un droit d’accès et de rectification aux informations qui vous concernent, que vous pouvez exercer en vous adressant à [adresse de contact]. Vous pouvez également, pour des motifs légitimes, vous opposer au traitement des données vous concernant.</p>');
        $registrationFormTranslation->setTopText(topText: '<p>Allez viens</p>');
    };

    yield 'registrationFormEN' => static function (PlatformFixtures $fixtures): Generator {
        $registrationFormTranslation = new RegistrationFormTranslation();

        yield $registrationFormTranslation;
        $registrationFormTranslation->setId(id: 'registrationFormEN');
        $registrationFormTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'registrationForm', class: TranslatableInterface::class));
        $registrationFormTranslation->setLocale(locale: 'en-GB');
        $registrationFormTranslation->setBottomText(bottomText: '<p>Yes we are RGPD compliant</p>');
        $registrationFormTranslation->setTopText(topText: '<p>Come on, come in !</p>');
    };
})();
