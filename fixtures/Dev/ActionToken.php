<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ActionToken;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'user5unsubscribeToken' => static function (PlatformFixtures $fixtures): Generator {
        $actionToken = new ActionToken(user: $fixtures->getReference(name: 'user5', class: User::class), action: 'unsubscribe', token: 'user5unsubscribeToken');

        yield $actionToken;
    };
})();
