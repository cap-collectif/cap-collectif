<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Entity\UserNotificationsConfiguration;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Entity\UserType;

return (static function (): Generator {
    $accounts = require __DIR__ . '/Accounts.php';
    $applyAccount = static function (User $user, string $name) use ($accounts): void {
        $account = $accounts[$name];
        $user->setUsername(username: $account['username']);
        $user->setEmail(email: $account['email']);
        $user->setPlainPassword(plainPassword: $account['plainPassword']);
        $user->setRoles(roles: $account['roles']);
    };

    yield 'user1' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user1');
        $applyAccount(user: $user, name: 'user1');
        $user->setFirstname(firstname: 'Laurent');
        $user->setLastname(lastname: 'Brunet');
        $user->setPhone(phone: '+3300000000');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicLaurent', class: Media::class));
        $user->setEnabled(enabled: true);
        $user->setBirthPlace(birthPlace: 'East blue');
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00')));
        $user->setConfirmedAccountAt(confirmedAccountAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 4 days'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'user2' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user2');
        $applyAccount(user: $user, name: 'user2');
        $user->setFirstname(firstname: 'Suzanne');
        $user->setLastname(lastname: 'Favot');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicSfavot', class: Media::class));
        $user->setCity(city: 'Antony');
        $user->setWebsiteUrl(websiteUrl: 'http://www.sfavot.fr');
        $user->setBiography(biography: 'Lorem ipsum dolor sit amet, consectetur adipisicing elit. Eum earum fuga quaerat expedita minima labore vitae voluptate, repellendus perspiciatis consequuntur cum, dignissimos quas temporibus consequatur tempora est repellat. Architecto, quia.');
        $user->setVip(vip: true);
        $user->setPhone(phone: '+3300000000');
        $user->setPhoneConfirmed(phoneConfirmed: true);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 1 days'));
    };

    yield 'user3' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user3');
        $applyAccount(user: $user, name: 'user3');
        $user->setFirstname(firstname: 'Xavier');
        $user->setLastname(lastname: 'Lacot');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicXavier', class: Media::class));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 2 days'));
    };

    yield 'user4' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userAdmin');
        $applyAccount(user: $user, name: 'user4');
        $user->setFirstname(firstname: 'Administrateur');
        $user->setLastname(lastname: 'authentifier');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setBirthPlace(birthPlace: 'Alabasta');
        $user->setVip(vip: true);
        $user->setPhone(phone: '+33675492871');
        $user->setPhoneConfirmed(phoneConfirmed: true);
        $user->setEnabled(enabled: true);
        $user->setPostalAddress(postalAddress: '[{"address_components":[{"long_name":"26","short_name":"26","types":["street_number"]},{"long_name":"Rue Claude Tillier","short_name":"Rue Claude Tillier","types":["route"]},{"long_name":"Paris","short_name":"Paris","types":["locality","political"]},{"long_name":"Département de Paris","short_name":"Département de Paris","types":["administrative_area_level_2","political"]},{"long_name":"Île-de-France","short_name":"IDF","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"75012","short_name":"75012","types":["postal_code"]}],"formatted_address":"26 Rue Claude Tillier, 75012 Paris, France","geometry":{"location":{"lat":48.84865730000001,"lng":2.3889227},"location_type":"ROOFTOP","viewport":{"south":48.84730831970851,"west":2.387573719708498,"north":48.85000628029151,"east":2.390271680291502}},"place_id":"ChIJrW-3zAxy5kcRvzuJuCmZqf0","plus_code":{"compound_code":"R9XQ+FH Paris, France","global_code":"8FW4R9XQ+FH"},"types":["street_address"]}]');
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 3 days'));
        $user->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'adminNotificationConfiguration', class: UserNotificationsConfiguration::class));
        $user->setSubscribedToProposalNews(subscribedToProposalNews: true);
    };

    yield 'user666' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'adminCapco');
        $applyAccount(user: $user, name: 'user666');
        $user->setFirstname(firstname: 'Administrateur');
        $user->setLastname(lastname: 'authentifier');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setVip(vip: true);
        $user->setPhone(phone: '+33675492871');
        $user->setPhoneConfirmed(phoneConfirmed: true);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 4 days'));
        $user->setSubscribedToProposalNews(subscribedToProposalNews: true);
    };

    yield 'user5' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user5');
        $applyAccount(user: $user, name: 'user5');
        $user->setFirstname(firstname: 'Utilisateur');
        $user->setLastname(lastname: 'authentifier');
        $user->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'allDisabledUserNotifications', class: UserNotificationsConfiguration::class));
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: null);
        $user->setDateOfBirth(dateOfBirth: new DateTime(datetime: '1996-03-01'));
        $user->setPostalAddress(postalAddress: '[{"address_components":[{"long_name":"26","short_name":"26","types":["street_number"]},{"long_name":"Rue Claude Tillier","short_name":"Rue Claude Tillier","types":["route"]},{"long_name":"Paris","short_name":"Paris","types":["locality","political"]},{"long_name":"Département de Paris","short_name":"Département de Paris","types":["administrative_area_level_2","political"]},{"long_name":"Île-de-France","short_name":"IDF","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"75012","short_name":"75012","types":["postal_code"]}],"formatted_address":"26 Rue Claude Tillier, 75012 Paris, France","geometry":{"location":{"lat":48.84865730000001,"lng":2.3889227},"location_type":"ROOFTOP","viewport":{"south":48.84730831970851,"west":2.387573719708498,"north":48.85000628029151,"east":2.390271680291502}},"place_id":"ChIJrW-3zAxy5kcRvzuJuCmZqf0","plus_code":{"compound_code":"R9XQ+FH Paris, France","global_code":"8FW4R9XQ+FH"},"types":["street_address"]}]');
        $user->setAddress(address: '12 rue des boulets');
        $user->setAddress2(address2: '2ieme etages');
        $user->setZipCode(zipCode: '75012');
        $user->setCity(city: 'Paris');
        $user->setBirthPlace(birthPlace: 'Skipiéa');
        $user->setPhone(phone: '+33635492871');
        $user->setPhoneConfirmed(phoneConfirmed: true);
        $user->setGender(gender: 'f');
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 5 days'));
        $user->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-01-01'));
        $user->setConfirmedAccountAt(confirmedAccountAt: (new DateTime(datetime: '2016-01-01 00:00:00'))->modify(modifier: '+ 4 days'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
        $user->setUserIdentificationCode(userIdentificationCode: $fixtures->getReference(name: 'code1', class: UserIdentificationCode::class));
    };

    foreach (range(start: 6, end: 200) as $i) {
        yield 'user' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $user = new User();

            yield $user;
            $user->setId(id: 'user' . $i);
            $user->setUsername(username: 'user' . $i);
            $user->setEmail(email: 'user' . $i . '@cap-collectif.com');
            $user->setFirstname(firstname: 'firstname' . $i);
            $user->setLastname(lastname: 'lastname' . $i);
            $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
            $user->setSalt(salt: 'avqhrb1jee8gw8c48gw8c8g4w4w4okk');
            $user->setPassword(password: '$2y$13$avqhrb1jee8gw8c48gw8cuLpm5DfMXyE2mOJIAXgkxnxnYAiwldNe');
            $user->setRoles(roles: ['ROLE_USER']);
            $user->setEnabled(enabled: true);
            $user->setCreatedAt(createdAt: (new DateTime(datetime: '2017-01-01'))->modify(modifier: "+ {$i} minutes"));
            $user->setConsentInternalCommunication(consentInternalCommunication: true);
        };
    }

    yield 'userSpyl' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userSpyl');
        $applyAccount(user: $user, name: 'userSpyl');
        $user->setFirstname(firstname: 'Aurélien');
        $user->setLastname(lastname: 'David');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicSpyl', class: Media::class));
        $user->setVip(vip: true);
        $user->setEnabled(enabled: true);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2015-03-01 11:00:00'));
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 11:00:00'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'userWelcomattic' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userWelcomattic');
        $applyAccount(user: $user, name: 'userWelcomattic');
        $user->setFirstname(firstname: 'Mathieu');
        $user->setLastname(lastname: 'Santostefano');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicWelcomattic', class: Media::class));
        $user->setVip(vip: true);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 8 days'));
    };

    yield 'user503' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user503');
        $applyAccount(user: $user, name: 'user503');
        $user->setFirstname(firstname: 'disabled');
        $user->setLastname(lastname: 'disabled');
        $user->setEnabled(enabled: false);
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicSfavot', class: Media::class));
        $user->setVip(vip: false);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 9 days'));
    };

    yield 'user504' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user504');
        $applyAccount(user: $user, name: 'user504');
        $user->setFirstname(firstname: 'prenom');
        $user->setLastname(lastname: 'nom');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: null);
        $user->setVip(vip: true);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 10 days'));
    };

    yield 'userKiroule' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userKiroule');
        $applyAccount(user: $user, name: 'userKiroule');
        $user->setFirstname(firstname: 'Pierre');
        $user->setLastname(lastname: 'Tondereau');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicKiroule', class: Media::class));
        $user->setVip(vip: true);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 11 days'));
        $user->setConfirmedAccountAt(confirmedAccountAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 12 days'));
    };

    yield 'user_not_confirmed' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user_not_confirmed');
        $applyAccount(user: $user, name: 'user_not_confirmed');
        $user->setFirstname(firstname: 'user_not_confirmed');
        $user->setLastname(lastname: 'user_not_confirmed');
        $user->setDateOfBirth(dateOfBirth: new DateTime(datetime: '1990-03-10'));
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setPhone(phone: '+33628353289');
        $user->setMedia(media: null);
        $user->setConfirmationToken(confirmationToken: 'azertyuiopqsdfghjklmwxcvbn1234567890ABCDEFG'); // Fixed confirmation token for development fixtures. gitleaks:allow
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 11 days')->modify(modifier: '+ 1 hours'));
    };

    yield 'userNotConfirmedWithContributions' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userNotConfirmedWithContributions');
        $applyAccount(user: $user, name: 'userNotConfirmedWithContributions');
        $user->setFirstname(firstname: 'userNotConfirmedWithContributions');
        $user->setLastname(lastname: 'userNotConfirmedWithContributions');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: null);
        $user->setConfirmationToken(confirmationToken: 'oklmoklmqsdfghjklmwxcvbn1234567890ABCDEFGHI'); // Fixed confirmation token for development fixtures. gitleaks:allow
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 11 days')->modify(modifier: '+ 2 hours'));
    };

    yield 'user_without_phone' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user511');
        $applyAccount(user: $user, name: 'user_without_phone');
        $user->setFirstname(firstname: 'user_without_phone');
        $user->setLastname(lastname: 'user_without_phone');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: null);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 00:00:00'));
    };

    yield 'user_with_phone_not_phone_confirmed' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user512');
        $applyAccount(user: $user, name: 'user_with_phone_not_phone_confirmed');
        $user->setFirstname(firstname: 'user_with_phone_not_phone_confirmed');
        $user->setLastname(lastname: 'user_with_phone_not_phone_confirmed');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: null);
        $user->setPhone(phone: '+33628353289');
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 12 days'));
    };

    yield 'user_with_code_not_phone_confirmed' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user513');
        $applyAccount(user: $user, name: 'user_with_code_not_phone_confirmed');
        $user->setFirstname(firstname: 'user_with_code_not_phone_confirmed');
        $user->setLastname(lastname: 'user_with_code_not_phone_confirmed');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: null);
        $user->setPhone(phone: '+33628232323');
        $user->setSmsConfirmationCode(code: '123456');
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 13 days'));
    };

    yield 'admin_without_password' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user514');
        $user->setUsername(username: 'admin_without_password');
        $user->setFirstname(firstname: 'admin_without_password');
        $user->setLastname(lastname: 'admin_without_password');
        $user->setEmail(email: 'admin_without_password@test.com');
        $user->setEnabled(enabled: false);
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setRoles(roles: ['ROLE_ADMIN']);
        $user->setMedia(media: null);
        $user->setConfirmationToken(confirmationToken: 'check-my-email-token-with-more-characters-1');
        $user->setResetPasswordToken(token: 'reset-my-password-token');
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 13 days'));
        $user->setSubscribedToProposalNews(subscribedToProposalNews: true);
    };

    yield 'user_updating_email' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user515');
        $user->setUsername(username: 'user_updating_email');
        $user->setFirstname(firstname: 'user_updating_email');
        $user->setLastname(lastname: 'user_updating_email');
        $user->setEmail(email: 'user_updating_email@test.com');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setRoles(roles: ['ROLE_USER']);
        $user->setMedia(media: null);
        $user->setNewEmailToConfirm(email: 'new-email-to-confirm@test.com');
        $user->setNewEmailConfirmationToken(token: 'check-my-new-email-token');
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 12:02:03'))->modify(modifier: '+ 14 days'));
        $user->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-01-01 13:37:42'));
    };

    yield 'userMaxime' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userMaxime');
        $applyAccount(user: $user, name: 'userMaxime');
        $user->setFirstname(firstname: 'Maxime');
        $user->setLastname(lastname: 'AURIAU');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicMaxiDev', class: Media::class));
        $user->setVip(vip: true);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-01-03 13:37:00'));
        $user->setEnabled(enabled: true);
        $user->setPhoneConfirmed(phoneConfirmed: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-03 13:37:00'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'userBellenger' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userBellenger');
        $applyAccount(user: $user, name: 'userBellenger');
        $user->setFirstname(firstname: 'Pierre');
        $user->setLastname(lastname: 'Bellenger');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicBellenger', class: Media::class));
        $user->setCity(city: 'Antony');
        $user->setWebsiteUrl(websiteUrl: 'http://www.sfavot.fr');
        $user->setBiography(biography: 'Lorem ipsum dolor sit amet, consectetur adipisicing elit. Eum earum fuga quaerat expedita minima labore vitae voluptate, repellendus perspiciatis consequuntur cum, dignissimos quas temporibus consequatur tempora est repellat. Architecto, quia.');
        $user->setVip(vip: true);
        $user->setPhone(phone: '+3300000000');
        $user->setPhoneConfirmed(phoneConfirmed: true);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 16 days'));
    };

    yield 'user_without_username' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user518');
        $applyAccount(user: $user, name: 'user_without_username');
        $user->setSlug(slug: 'user518');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 17 days'));
    };

    yield 'userJean' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userJean');
        $applyAccount(user: $user, name: 'userJean');
        $user->setFirstname(firstname: 'Jean');
        $user->setLastname(lastname: 'Treibert');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicJean', class: Media::class));
        $user->setBiography(biography: 'Yrf pungf qbzvarebag ovragbg yr zbaqr.');
        $user->setVip(vip: true);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-03 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2018-09-03 09:30:00'));
        $user->setFacebookId(facebook_id: '153808779501692');
        $user->setFacebookAccessToken(facebook_access_token: 'INSERT_A_REAL_SECRET');
    };

    yield 'userJeanDuplicates' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userJeanDuplicates');
        $applyAccount(user: $user, name: 'userJeanDuplicates');
        $user->setFirstname(firstname: 'Jean');
        $user->setLastname(lastname: 'Treibert');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicJean', class: Media::class));
        $user->setBiography(biography: 'Yrf pungf qbzvarebag ovragbg yr zbaqr.');
        $user->setVip(vip: true);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-03 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2018-09-05 09:30:00'));
        $user->setFacebookId(facebook_id: '153808779501692-duplicates');
        $user->setFacebookAccessToken(facebook_access_token: 'INSERT_A_REAL_SECRET');
    };

    yield 'user520' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user520');
        $applyAccount(user: $user, name: 'user520');
        $user->setFirstname(firstname: 'Saitama');
        $user->setLastname(lastname: 'Dono');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicSfavot', class: Media::class));
        $user->setBiography(biography: 'Miskin il a que le role user.');
        $user->setVip(vip: true);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:14:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 18 days'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'user521' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user521');
        $applyAccount(user: $user, name: 'user521');
        $user->setFirstname(firstname: 'userToDelete');
        $user->setLastname(lastname: 'userToDelete');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setBiography(biography: 'Supprime ma vie stp.');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:14:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 18 days'));
    };

    yield 'english_user' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'user522');
        $user->setUsername(username: 'johnsmith');
        $user->setFirstname(firstname: 'John');
        $user->setLastname(lastname: 'Smith');
        $user->setEmail(email: 'john.smith@england.uk');
        $user->setLocale(locale: 'en-GB');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setRoles(roles: ['ROLE_USER']);
        $user->setMedia(media: null);
        $user->setNewEmailToConfirm(email: 'john.smith@england.eu');
        $user->setNewEmailConfirmationToken(token: 'check-my-new-email-token-english');
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 12:02:03'))->modify(modifier: '+ 14 days'));
        $user->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-01-01 13:37:42'));
    };

    yield 'userSupervisor' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userSupervisor');
        $applyAccount(user: $user, name: 'userSupervisor');
        $user->setFirstname(firstname: 'supervisor');
        $user->setLastname(lastname: 'supervisor');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setBiography(biography: 'Je super vise.');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:16:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 13:01:02'))->modify(modifier: '+ 18 days'));
    };

    yield 'userSupervisor2' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userSupervisor2');
        $applyAccount(user: $user, name: 'userSupervisor2');
        $user->setFirstname(firstname: 'supervisor2');
        $user->setLastname(lastname: 'supervisor2');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setBiography(biography: 'Je super vise deux fois.');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:15:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 09:14:07'))->modify(modifier: '+ 18 days'));
    };

    yield 'userDecisionMaker' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userDecisionMaker');
        $applyAccount(user: $user, name: 'userDecisionMaker');
        $user->setFirstname(firstname: 'decisionmaker');
        $user->setLastname(lastname: 'decisionmaker');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setBiography(biography: 'CÉ MOI QUI DÉCIDE.');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:18:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 03:02:01'))->modify(modifier: '+ 18 days'));
    };

    yield 'userAnalyst' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userAnalyst');
        $applyAccount(user: $user, name: 'userAnalyst');
        $user->setFirstname(firstname: 'analyst');
        $user->setLastname(lastname: 'analyst');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setBiography(biography: 'Je suis l\'analyste.');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:18:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 03:02:01'))->modify(modifier: '+ 19 days'));
    };

    yield 'userAnalyst2' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userAnalyst2');
        $applyAccount(user: $user, name: 'userAnalyst2');
        $user->setFirstname(firstname: 'analyst2');
        $user->setLastname(lastname: 'analyst2');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setBiography(biography: 'Je suis l\'analyste 2.');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:18:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 03:02:01'))->modify(modifier: '+ 19 days'));
    };

    yield 'userAgui' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userAgui');
        $applyAccount(user: $user, name: 'userAgui');
        $user->setFirstname(firstname: 'Julien');
        $user->setLastname(lastname: 'AGUILAR');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicAgui', class: Media::class));
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2019-09-09 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2019-09-09 09:30:00'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'userVincent' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userVincent');
        $applyAccount(user: $user, name: 'userVincent');
        $user->setFirstname(firstname: 'Vincent');
        $user->setLastname(lastname: 'DEPLAIS');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicVincent', class: Media::class));
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2019-12-02 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2019-12-02 09:30:00'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'userOmar' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userOmar');
        $applyAccount(user: $user, name: 'userOmar');
        $user->setFirstname(firstname: 'Omar');
        $user->setLastname(lastname: 'Jbara');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicOmar', class: Media::class));
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-10-17 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2018-10-17 09:30:00'));
    };

    yield 'userTheo' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userTheo');
        $applyAccount(user: $user, name: 'userTheo');
        $user->setFirstname(firstname: 'Théo');
        $user->setLastname(lastname: 'Bourgoin');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicTheo', class: Media::class));
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2019-06-03 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2019-06-03 09:30:00'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'userMultipleOrganizations' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userMultipleOrganizations');
        $applyAccount(user: $user, name: 'userMultipleOrganizations');
        $user->setFirstname(firstname: 'Multi');
        $user->setLastname(lastname: 'Organization');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2025-01-02 00:00:00'));
    };

    yield 'userJpec' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userJpec');
        $applyAccount(user: $user, name: 'userJpec');
        $user->setFirstname(firstname: 'Jean Paul');
        $user->setLastname(lastname: 'Bella');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicJpec', class: Media::class));
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2019-07-15 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2019-07-15 09:30:00'));
    };

    yield 'userMickael' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userMickael');
        $applyAccount(user: $user, name: 'userMickael');
        $user->setFirstname(firstname: 'Mickael');
        $user->setLastname(lastname: 'Buliard');
        $user->setBiography(biography: 'La raclette c\'est bon.');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicMickael', class: Media::class));
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2019-11-04 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2019-11-04 09:30:00'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'userIan' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userIan');
        $applyAccount(user: $user, name: 'userIan');
        $user->setFirstname(firstname: 'Ian');
        $user->setLastname(lastname: 'DUCROT--THOLLON-POMMEROL');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicIan', class: Media::class));
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2020-03-09 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-09 09:30:00'));
    };

    yield 'userMaximeQA' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userMaximeQA');
        $applyAccount(user: $user, name: 'userMaximeQA');
        $user->setBiography(biography: 'Le mec qui met des retours partout');
        $user->setFirstname(firstname: 'Maxime');
        $user->setLastname(lastname: 'QA');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicMaxQA', class: Media::class));
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:18:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 03:02:01'))->modify(modifier: '+ 19 days'));
    };

    yield 'userNotConnectedFranceConnect' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userNotConnectedFranceConnect');
        $applyAccount(user: $user, name: 'userNotConnectedFranceConnect');
        $user->setFirstname(firstname: 'Angela Claire Louise');
        $user->setLastname(lastname: 'DUBOIS');
        $user->setDateOfBirth(dateOfBirth: new DateTime(datetime: '1990-03-10'));
        $user->setBirthplace(birthPlace: 'nowhere');
        $user->setGender(gender: 'f');
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2020-03-09 09:30:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2020-03-09 09:30:00'));
        $user->setBiography(biography: 'Je suis france connect pas encore associé.');
    };

    yield 'userConnectedFranceConnect' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userConnectedFranceConnect');
        $user->setUsername(username: 'LAMPE Geraldine');
        $user->setFirstname(firstname: 'Geraldine');
        $user->setLastname(lastname: 'LAMPE');
        $user->setEmail(email: 'ducowanet-7006@yopmail.com');
        $user->setRoles(roles: ['ROLE_USER']);
        $user->setEnabled(enabled: true);
        $createdAt = new DateTime(datetime: '2020-03-10 09:30:00');
        $user->setCreatedAt(createdAt: $createdAt);
        $user->setUpdatedAt(updatedAt: $createdAt);
        $user->setBiography(biography: 'Je suis créé via france connect');
        $user->setFranceConnectId(franceConnectId: '3e3a3c86b26a5d67b015409f4ea2c0258f5014717136811eac432053bc2c9740v1');
        $user->setFranceConnectAccessToken(accessToken: 'INSERT_A_REAL_SECRET');
    };

    yield 'duplicatesUserConnectedFranceConnect' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'duplicatesUserConnectedFranceConnect');
        $user->setUsername(username: 'LAMPE Gerare');
        $user->setFirstname(firstname: 'Gerare');
        $user->setLastname(lastname: 'LAMPE');
        $user->setEmail(email: 'gerare@yopmail.com');
        $user->setRoles(roles: ['ROLE_USER']);
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2020-04-10 09:30:00'));
        $user->setBiography(biography: 'Je suis un doublon');
        $user->setFranceConnectId(franceConnectId: '3e3a3c86b26a5d67b015409f4ea2c0258f5014717136811eac432053bc2c9740v1-duplicates');
        $user->setFranceConnectAccessToken(accessToken: 'INSERT_A_REAL_SECRET');
    };

    yield 'userBobMarley' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userBobMarley');
        $applyAccount(user: $user, name: 'userBobMarley');
        $user->setFirstname(firstname: 'Bob');
        $user->setLastname(lastname: 'Marley');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicBobMarley', class: Media::class));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '1945-02-06 00:00:00'));
        $user->setBiography(biography: 'Robert Nesta Marley dit Bob Marley, né le 6 février 1945 à Nine Mile et mort le 11 mai 1981 à Miami d\'un cancer généralisé, est un auteur-compositeur-interprète et musicien jamaïcain.');
    };

    yield 'userLaurentAlexandre' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userLaurentAlexandre');
        $applyAccount(user: $user, name: 'userLaurentAlexandre');
        $user->setFirstname(firstname: 'Laurent');
        $user->setLastname(lastname: 'Alexandre');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicLaurentAlexandre', class: Media::class));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '1945-02-06 00:00:00'));
        $user->setBiography(biography: 'Laurent Alexandre, né le 10 juin 1960 à Paris, haut fonctionnaire et médecin de formation, est un entrepreneur, écrivain et militant politique français.');
    };

    yield 'userWithConfirmedPhone' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userWithConfirmedPhone');
        $applyAccount(user: $user, name: 'userWithConfirmedPhone');
        $user->setFirstname(firstname: 'userWithConfirmedPhone');
        $user->setLastname(lastname: 'userWithConfirmedPhone');
        $user->setPhone(phone: '+3300000000');
        $user->setPhoneConfirmed(phoneConfirmed: true);
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setEnabled(enabled: true);
        $user->setBirthPlace(birthPlace: 'Paris');
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00')));
        $user->setConfirmedAccountAt(confirmedAccountAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 4 days'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'ChristopheCassou' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'ChristopheCassou');
        $applyAccount(user: $user, name: 'ChristopheCassou');
        $user->setFirstname(firstname: 'Christophe');
        $user->setLastname(lastname: 'Cassou');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicCassou', class: Media::class));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '1971-10-29 00:00:00'));
        $user->setConfirmedAccountAt(confirmedAccountAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: '+ 4 days'));
        $user->setBiography(biography: 'Directeur de Recherche atCNRS, Climatologue/Climate scientistAuteur principal 6e rapport #GIEC/atIPCC_CH 2021-22CoFondateur atTrainDuClimat');
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'valerieMassonDelmotte' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'valerieMassonDelmotte');
        $applyAccount(user: $user, name: 'valerieMassonDelmotte');
        $user->setFirstname(firstname: 'Valérie');
        $user->setLastname(lastname: 'Masson Delmotte');
        $user->setMedia(media: $fixtures->getReference(name: 'ProfilePicVMD', class: Media::class));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '1972-10-29 00:00:00'));
        $user->setBiography(biography: 'Valérie Masson-Delmotte, née le 29 octobre 1971 à Nancy1, est une paléoclimatologue française. Elle est directrice de recherche au CEA et coprésidente du groupe no 1 du GIEC depuis 2015.');
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'userMediator' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userMediator');
        $applyAccount(user: $user, name: 'userMediator');
        $user->setFirstname(firstname: 'mediator');
        $user->setLastname(lastname: 'mediator');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType1', class: UserType::class));
        $user->setBiography(biography: 'Je suis un mediateur');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:16:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 13:01:02'))->modify(modifier: '+ 18 days'));
    };

    yield 'userMyriam' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'userMyriam');
        $applyAccount(user: $user, name: 'userMyriam');
        $user->setFirstname(firstname: 'myriam');
        $user->setLastname(lastname: 'mira');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserType5', class: UserType::class));
        $user->setBiography(biography: 'J\'ai un chat fâché et plein de guitares.');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2018-09-05 17:16:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 13:01:02'))->modify(modifier: '+ 18 days'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'emailingAdmin' => static function (PlatformFixtures $fixtures) use ($applyAccount): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'emailingAdmin');
        $applyAccount(user: $user, name: 'emailingAdmin');
        $user->setFirstname(firstname: 'Emailing');
        $user->setLastname(lastname: 'Admin');
        $user->setPhone(phone: '+3300000000');
        $user->setUserType(userType: $fixtures->getReference(name: 'UserTypeEmaling', class: UserType::class));
        $user->setBiography(biography: 'Je fais des campagnes de mails.');
        $user->setVip(vip: false);
        $user->setEmailConfirmationSentAt(date: new DateTime(datetime: '2025-01-01 17:00:00'));
        $user->setEnabled(enabled: true);
        $user->setCreatedAt(createdAt: new DateTime(datetime: '2025-01-01 17:00:00'));
        $user->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    foreach (range(start: 1, end: 22) as $i) {
        yield 'emailingUser' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $user = new User();

            yield $user;
            $user->setId(id: 'emailingUser' . $i);
            $user->setUsername(username: 'emailingUser' . $i);
            $user->setEmail(email: 'emailing.user' . $i . '@fake-email.com');
            $user->setFirstname(firstname: 'Emailing' . $i);
            $user->setLastname(lastname: 'User' . $i);
            $user->setUserType(userType: $fixtures->getReference(name: 'UserTypeEmaling', class: UserType::class));
            $user->setSalt(salt: 'avqhrb1jee8gw8c48gw8c8g4w4w4okk');
            $user->setPassword(password: '$2y$13$avqhrb1jee8gw8c48gw8cuLpm5DfMXyE2mOJIAXgkxnxnYAiwldNe');
            $user->setRoles(roles: ['ROLE_USER']);
            $user->setEnabled(enabled: true);
            $user->setCreatedAt(createdAt: new DateTime(datetime: '2025-01-01 17:00:00'));
            $user->setConsentInternalCommunication(consentInternalCommunication: true);
        };
    }
})();
