<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\UserConnection;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 5) as $i) {
        yield 'connection' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $userConnection = new UserConnection();

            yield $userConnection;
            $userConnection->setId(id: (string) $i);
            $userConnection->setEmail(email: 'lbrunet@cap-collectif.com');
            $userConnection->setDatetime(datetime: (new DateTime(datetime: '2017-01-01'))->modify(modifier: "+ {$i} minutes"));
            $userConnection->setIpAddress(ipAddress: '192.168.64.1');
            $userConnection->setNavigator(navigator: 'NavigatorTest');
            $userConnection->setSuccess(success: false);
        };
    }

    yield 'connection6' => static function (PlatformFixtures $fixtures): Generator {
        $userConnection = new UserConnection();

        yield $userConnection;
        $userConnection->setId(id: '6');
        $userConnection->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $userConnection->setEmail(email: 'lbrunet@cap-collectif.com');
        $userConnection->setDatetime(datetime: (new DateTime(datetime: '2017-01-01'))->modify(modifier: '+ 6 minutes'));
        $userConnection->setNavigator(navigator: 'NavigatorTest');
        $userConnection->setIpAddress(ipAddress: '192.168.64.1');
        $userConnection->setSuccess(success: true);
    };
})();
