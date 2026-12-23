<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SmsOrder;

return (static function (): Generator {
    yield 'smsOrder1' => static function (PlatformFixtures $fixtures): Generator {
        $smsOrder = new SmsOrder();

        yield $smsOrder;
        $smsOrder->setId(id: 'smsOrder1');
        $smsOrder->setAmount(amount: 1000);
        $smsOrder->setIsProcessed(isProcessed: true);
        $smsOrder->setCreatedAt(createdAt: new DateTime(datetime: '2022-02-21 00:00:00'));
        $smsOrder->setUpdatedAt(updatedAt: new DateTime(datetime: '2022-02-21 00:00:00'));
    };

    yield 'smsOrder2' => static function (PlatformFixtures $fixtures): Generator {
        $smsOrder = new SmsOrder();

        yield $smsOrder;
        $smsOrder->setId(id: 'smsOrder2');
        $smsOrder->setAmount(amount: 5000);
        $smsOrder->setIsProcessed(isProcessed: false);
        $smsOrder->setCreatedAt(createdAt: new DateTime(datetime: '2022-02-25 00:00:00'));
        $smsOrder->setUpdatedAt(updatedAt: new DateTime(datetime: '2022-02-25 00:00:00'));
    };
})();
