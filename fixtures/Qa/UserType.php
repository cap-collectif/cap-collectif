<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\UserBundle\Entity\UserType;

return (static function (): Generator {
    yield 'UserType7' => static function (PlatformFixtures $fixtures): Generator {
        $userType = new UserType();

        yield $userType;
        $userType->setId(id: '7');
    };
})();
