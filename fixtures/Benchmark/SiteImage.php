<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SiteImage;

return (static function (): Generator {
    yield 'SiteImageSiteFavicon' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'favicon');
        $siteImage->setCategory(category: 'global');
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 1);
    };
})();
