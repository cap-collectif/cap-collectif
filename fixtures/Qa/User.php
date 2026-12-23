<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Entity\UserType;

return (static function (): Generator {
    yield 'userMax' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userMax');
        $user->setUsername(username: 'AdminMax');
        $user->setFirstname(firstname: 'Max');
        $user->setLastname(lastname: 'Pou');
        $user->setEmail(email: 'maxime.pouessel+2@cap-collectif.com');
        $user->setPhone(phone: '+3300000000');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType7', class: UserType::class));
        $user->setPlainPassword(plainPassword: 'Aa123456');
        $user->setRoles(roles: ['ROLE_ADMIN']);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-01 00:00:00')));
        $user->setConfirmedAccountAt(confirmedAccountAt: (new DateTime(datetime: '2024-01-01 00:01:00'))->modify(modifier: '+ 4 days'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'userCreateurProjet' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userCreateurProjet');
        $user->setUsername(username: 'Admin Projet');
        $user->setFirstname(firstname: 'Admin');
        $user->setLastname(lastname: 'Createur');
        $user->setEmail(email: 'maxime.pouessel+1@cap-collectif.com');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType7', class: UserType::class));
        $user->setPlainPassword(plainPassword: 'Aa123456');
        $user->setRoles(roles: ['ROLE_USER', 'ROLE_PROJECT_ADMIN']);
        $user->setCity(city: 'Paris');
        $user->setBiography(biography: 'Lorem ipsum dolor sit amet, consectetur adipisicing elit. Eum earum fuga quaerat expedita minima labore vitae voluptate, repellendus perspiciatis consequuntur cum, dignissimos quas temporibus consequatur tempora est repellat. Architecto, quia.');
        $user->setPhone(phone: '+3300000000');
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-04 00:00:00')));
    };

    yield 'userOrgaMax' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userOrgaMax');
        $user->setUsername(username: 'OrgaMax');
        $user->setFirstname(firstname: 'Max');
        $user->setLastname(lastname: 'Orga');
        $user->setEmail(email: 'maxime.pouessel+5@cap-collectif.com');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType7', class: UserType::class));
        $user->setPlainPassword(plainPassword: 'Aa123456');
        $user->setRoles(roles: ['ROLE_USER']);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-04 00:00:00')));
    };

    yield 'userCollectivite' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userCollectivite');
        $user->setUsername(username: 'Un utilisateur de la collectivite');
        $user->setFirstname(firstname: 'Collec');
        $user->setLastname(lastname: 'Tivite');
        $user->setEmail(email: 'maxime.pouessel+3@cap-collectif.com');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType7', class: UserType::class));
        $user->setPlainPassword(plainPassword: 'Aa123456');
        $user->setRoles(roles: ['ROLE_USER']);
        $user->setEnabled(enabled: true);
        $user->setPostalAddress(postalAddress: '[{"address_components":[{"long_name":"26","short_name":"26","types":["street_number"]},{"long_name":"Rue Claude Tillier","short_name":"Rue Claude Tillier","types":["route"]},{"long_name":"Paris","short_name":"Paris","types":["locality","political"]},{"long_name":"Département de Paris","short_name":"Département de Paris","types":["administrative_area_level_2","political"]},{"long_name":"Île-de-France","short_name":"IDF","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"75012","short_name":"75012","types":["postal_code"]}],"formatted_address":"26 Rue Claude Tillier, 75012 Paris, France","geometry":{"location":{"lat":48.84865730000001,"lng":2.3889227},"location_type":"ROOFTOP","viewport":{"south":48.84730831970851,"west":2.387573719708498,"north":48.85000628029151,"east":2.390271680291502}},"place_id":"ChIJrW-3zAxy5kcRvzuJuCmZqf0","plus_code":{"compound_code":"R9XQ+FH Paris, France","global_code":"8FW4R9XQ+FH"},"types":["street_address"]}]');
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-04 00:00:00')));
    };

    yield 'userEmmanuelle' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userEmmanuelle');
        $user->setUsername(username: 'Emmanuelle');
        $user->setFirstname(firstname: 'Emmanuelle');
        $user->setLastname(lastname: 'Babilaere');
        $user->setEmail(email: 'emmanuelle@cap-collectif.com');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType7', class: UserType::class));
        $user->setPlainPassword(plainPassword: 'Aa123456');
        $user->setRoles(roles: ['ROLE_ADMIN']);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-04 00:00:00')));
    };

    yield 'userLouise' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userLouise');
        $user->setUsername(username: 'Louise');
        $user->setFirstname(firstname: 'Louise');
        $user->setLastname(lastname: 'Massol Dillon');
        $user->setEmail(email: 'louise@cap-collectif.com');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType7', class: UserType::class));
        $user->setPlainPassword(plainPassword: 'Aa123456');
        $user->setRoles(roles: ['ROLE_ADMIN']);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-04 00:00:00')));
    };

    yield 'userSylvain' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userSylvain');
        $user->setUsername(username: 'Sylvain');
        $user->setFirstname(firstname: 'Sylvain');
        $user->setLastname(lastname: 'Boutoille');
        $user->setEmail(email: 'sylvain.boutoille@cap-collectif.com');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType7', class: UserType::class));
        $user->setPlainPassword(plainPassword: 'Aa123456');
        $user->setRoles(roles: ['ROLE_ADMIN']);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-04 00:00:00')));
    };
})();
