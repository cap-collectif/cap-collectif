<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Security\UserIdentificationCodeList;

return (static function (): Generator {
    yield 'newList' => static function (PlatformFixtures $fixtures): Generator {
        $userIdentificationCodeList = new UserIdentificationCodeList();

        yield $userIdentificationCodeList;
        $userIdentificationCodeList->setId(id: 'newList');
        $userIdentificationCodeList->setName(name: 'Nouvelle Liste');
        $userIdentificationCodeList->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
    };
})();
