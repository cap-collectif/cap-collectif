<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Entity\UserType;

return (static function (): Generator {
    yield 'user1' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setUsername(username: 'capco');
        $user->setEmail(email: 'admin@cap-collectif.com');
        $user->setEnabled(enabled: true);
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType2', class: UserType::class));
        $user->setPlainPassword(plainPassword: $fixtures->parameters->get(name: 'default_super_admin_password'));
        $user->setRoles(roles: ['ROLE_SUPER_ADMIN']);
        $user->setConfirmationToken(confirmationToken: null);
        $user->setPhone(phone: '33678913245');
        $user->setFirstname(firstname: 'Capco');
        $user->setLastname(lastname: 'Lectif');
        $user->setAddress(address: '25 rue claude tiller');
        $user->setAddress2(address2: '3ieme etage');
        $user->setZipCode(zipCode: '75012');
        $user->setCity(city: 'Paris');
        $user->setGender(gender: 'm');
        $user->setDateOfBirth(dateOfBirth: new DateTime(datetime: '2014-03-01'));
    };
})();
