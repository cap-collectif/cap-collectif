<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\UserInvite;

return (static function (): Generator {
    yield 'userInviteMax' => static function (PlatformFixtures $fixtures): Generator {
        $userInvite = new UserInvite();

        yield $userInvite;
        $userInvite->setId(id: 'userInviteMax');
        $userInvite->setCreatedAt(createdAt: new DateTime(datetime: '2020-07-31 00:00:51'));
        $userInvite->setEmail(email: 'maxime.pouessel+12346@cap-collectif.com');
        $userInvite->setExpiresAt(expiresAt: new DateTime(datetime: '2020-08-03 00:00:51'));
        $userInvite->setIsAdmin(isAdmin: false);
        $userInvite->setIsProjectAdmin(isProjectAdmin: false);
        $userInvite->setToken(token: 'fakeToken');
    };
})();
