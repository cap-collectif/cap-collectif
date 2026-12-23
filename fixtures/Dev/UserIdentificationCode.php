<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Entity\Security\UserIdentificationCodeList;

return (static function (): Generator {
    yield 'code1' => static function (PlatformFixtures $fixtures): Generator {
        $userIdentificationCode = new UserIdentificationCode();

        yield $userIdentificationCode;
        $userIdentificationCode->setIdentificationCode(identificationCode: 'DK2AZ554');
        $userIdentificationCode->setList(list: $fixtures->getReference(name: 'newList', class: UserIdentificationCodeList::class));
        $userIdentificationCode->setTitle(title: 'Mlle');
        $userIdentificationCode->setFirstname(firstname: 'Utilisateur');
        $userIdentificationCode->setLastname(lastname: 'authentifier');
        $userIdentificationCode->setAddress1(address1: '12 rue des boulets');
        $userIdentificationCode->setAddress2(address2: '2ieme etages');
        $userIdentificationCode->setZipCode(zipCode: '75012');
        $userIdentificationCode->setCity(city: 'Paris');
        $userIdentificationCode->setCountry(country: 'France');
        $userIdentificationCode->setEmail(email: 'user@test.com');
    };

    yield 'code2' => static function (PlatformFixtures $fixtures): Generator {
        $userIdentificationCode = new UserIdentificationCode();

        yield $userIdentificationCode;
        $userIdentificationCode->setIdentificationCode(identificationCode: 'GG2AZR54');
        $userIdentificationCode->setList(list: $fixtures->getReference(name: 'newList', class: UserIdentificationCodeList::class));
        $userIdentificationCode->setTitle(title: 'M');
        $userIdentificationCode->setFirstname(firstname: 'Jean-Michel');
        $userIdentificationCode->setLastname(lastname: 'Dupuis');
        $userIdentificationCode->setAddress1(address1: '15 rue des marguerites');
        $userIdentificationCode->setAddress2(address2: '2ieme etages');
        $userIdentificationCode->setAddress3(address3: 'appt 4');
        $userIdentificationCode->setZipCode(zipCode: '94400');
        $userIdentificationCode->setCity(city: 'Vitry s/Seine');
        $userIdentificationCode->setCountry(country: 'France');
    };
})();
