<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SenderEmailDomain;

return (static function (): Generator {
    yield 'mandrillCapco' => static function (PlatformFixtures $fixtures): Generator {
        $senderEmailDomain = new SenderEmailDomain();

        yield $senderEmailDomain;
        $senderEmailDomain->setId(id: 'mandrillCapco');
        $senderEmailDomain->setValue(value: 'cap-collectif.com');
        $senderEmailDomain->setService(service: 'mandrill');
    };

    yield 'mailjetCapco' => static function (PlatformFixtures $fixtures): Generator {
        $senderEmailDomain = new SenderEmailDomain();

        yield $senderEmailDomain;
        $senderEmailDomain->setId(id: 'mailjetCapco');
        $senderEmailDomain->setValue(value: 'cap-collectif.com');
        $senderEmailDomain->setService(service: 'mailjet');
    };

    yield 'mailjetElysee' => static function (PlatformFixtures $fixtures): Generator {
        $senderEmailDomain = new SenderEmailDomain();

        yield $senderEmailDomain;
        $senderEmailDomain->setId(id: 'mailjetElysee');
        $senderEmailDomain->setValue(value: 'elysee.gouv');
        $senderEmailDomain->setService(service: 'mailjet');
    };
})();
