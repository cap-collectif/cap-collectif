<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SiteSettings;

return (static function (): Generator {
    yield 'siteSetting' => static function (PlatformFixtures $fixtures): Generator {
        $siteSettings = new SiteSettings();

        yield $siteSettings;
        $siteSettings->setId(id: 'siteSetting');
        $siteSettings->setStatus(status: 'IDLE');
    };
})();
