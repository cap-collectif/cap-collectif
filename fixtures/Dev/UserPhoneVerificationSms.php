<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\UserPhoneVerificationSms;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'userPhoneVerifSmsAlreadyConfirmed' => static function (PlatformFixtures $fixtures): Generator {
        $userPhoneVerificationSms = new UserPhoneVerificationSms();

        yield $userPhoneVerificationSms;
        $userPhoneVerificationSms->setId(id: 'userPhoneVerifSmsAlreadyConfirmed');
        $userPhoneVerificationSms->setUser(user: $fixtures->getReference(name: 'userWithConfirmedPhone', class: User::class));
        $userPhoneVerificationSms->setStatus(status: 'APPROVED');
        $userPhoneVerificationSms->setCreatedAt(createdAt: new DateTime(datetime: '2021-12-08 17:01:53'));
    };

    yield 'userPhoneVerifSmsPending' => static function (PlatformFixtures $fixtures): Generator {
        $userPhoneVerificationSms = new UserPhoneVerificationSms();

        yield $userPhoneVerificationSms;
        $userPhoneVerificationSms->setId(id: 'userPhoneVerifSmsPending');
        $userPhoneVerificationSms->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $userPhoneVerificationSms->setStatus(status: 'PENDING');
        $userPhoneVerificationSms->setCreatedAt(createdAt: new DateTime(datetime: '2021-12-08 17:01:53'));
    };
})();
