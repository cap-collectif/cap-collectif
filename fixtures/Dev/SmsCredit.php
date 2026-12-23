<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SmsCredit;
use Capco\AppBundle\Entity\SmsOrder;

return (static function (): Generator {
    yield 'smsCredit1' => static function (PlatformFixtures $fixtures): Generator {
        $smsCredit = new SmsCredit();

        yield $smsCredit;
        $smsCredit->setId(id: 'smsCredit1');
        $smsCredit->setAmount(amount: 1000);
        $smsCredit->setSmsOrder(smsOrder: $fixtures->getReference(name: 'smsOrder1', class: SmsOrder::class));
        $smsCredit->setCreatedAt(createdAt: new DateTime(datetime: '2022-02-21 00:00:00'));
        $smsCredit->setUpdatedAt(updatedAt: new DateTime(datetime: '2022-02-21 00:00:00'));
    };
})();
