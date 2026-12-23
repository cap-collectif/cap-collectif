<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SenderEmail;

return (static function (): Generator {
    yield 'assistance-capco' => static function (PlatformFixtures $fixtures): Generator {
        $senderEmail = new SenderEmail();

        yield $senderEmail;
        $senderEmail->setLocale(locale: 'assistance');
        $senderEmail->setDomain(domain: 'cap-collectif.com');
        $senderEmail->setIsDefault(isDefault: true);
    };
})();
