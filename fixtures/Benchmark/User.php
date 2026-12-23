<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'admin' => static function (PlatformFixtures $fixtures): Generator {
        $user = new User();

        yield $user;
        $user->setId(id: 'admin');
        $user->setUsername(username: 'admin');
        $user->setSlug(slug: 'admin');
        $user->setEmail(email: 'admin@cap-collectif.com');
        $user->setEnabled(enabled: true);
        $user->setUserType(userType: null);
        $user->setSalt(salt: 'avqhrb1jee8gw8c48gw8c8g4w4w4okk');
        $user->setPassword(password: htmlentities(string: '$2y$13$avqhrb1jee8gw8c48gw8cuLpm5DfMXyE2mOJIAXgkxnxnYAiwldNe'));
        $user->setRoles(roles: ['ROLE_SUPER_ADMIN']);
        $user->setConfirmationToken(confirmationToken: null);
        $user->setPhoneConfirmed(phoneConfirmed: true);
    };

    foreach (range(start: 1, end: 1000) as $i) {
        yield 'voter' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $user = new User();

            yield $user;
            $user->setId(id: 'voter' . $i);
            $user->setUsername(username: 'voter' . $i);
            $user->setSlug(slug: 'voter' . $i);
            $user->setEmail(email: 'voter' . $i . '@cap-collectif.com');
            $user->setEnabled(enabled: true);
            $user->setUserType(userType: null);
            $user->setSalt(salt: 'avqhrb1jee8gw8c48gw8c8g4w4w4okk');
            $user->setPassword(password: htmlentities(string: '$2y$13$avqhrb1jee8gw8c48gw8cuLpm5DfMXyE2mOJIAXgkxnxnYAiwldNe'));
            $user->setConfirmationToken(confirmationToken: null);
            $user->setPhoneConfirmed(phoneConfirmed: true);
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'user' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $user = new User();

            yield $user;
            $user->setId(id: 'user' . $i);
            $user->setUsername(username: 'user' . $i);
            $user->setSlug(slug: 'user' . $i);
            $user->setEmail(email: 'user' . $i . '@cap-collectif.com');
            $user->setEnabled(enabled: true);
            $user->setUserType(userType: null);
            $user->setSalt(salt: 'avqhrb1jee8gw8c48gw8c8g4w4w4okk');
            $user->setPassword(password: htmlentities(string: '$2y$13$avqhrb1jee8gw8c48gw8cuLpm5DfMXyE2mOJIAXgkxnxnYAiwldNe'));
            $user->setConfirmationToken(confirmationToken: null);
            $user->setPhoneConfirmed(phoneConfirmed: true);
        };
    }
})();
