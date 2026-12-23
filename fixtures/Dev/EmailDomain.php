<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\EmailDomain;
use Capco\AppBundle\Entity\RegistrationForm;

return (static function (): Generator {
    yield 'domain1' => static function (PlatformFixtures $fixtures): Generator {
        $emailDomain = new EmailDomain();

        yield $emailDomain;
        $emailDomain->setValue(value: 'jolicode.com');
        $emailDomain->setRegistrationForm(registrationForm: $fixtures->getReference(name: 'registrationForm', class: RegistrationForm::class));
    };

    yield 'domain2' => static function (PlatformFixtures $fixtures): Generator {
        $emailDomain = new EmailDomain();

        yield $emailDomain;
        $emailDomain->setValue(value: 'cap-collectif.com');
        $emailDomain->setRegistrationForm(registrationForm: $fixtures->getReference(name: 'registrationForm', class: RegistrationForm::class));
    };
})();
