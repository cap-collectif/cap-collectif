<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ExternalServiceConfiguration;

return (static function (): Generator {
    yield 'Mailer' => static function (PlatformFixtures $fixtures): Generator {
        $externalServiceConfiguration = new ExternalServiceConfiguration();

        yield $externalServiceConfiguration;
        $externalServiceConfiguration->setType(type: 'mailer');
        $externalServiceConfiguration->setValue(value: 'mandrill');
    };
})();
