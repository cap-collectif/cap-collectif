<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Theme;

return (static function (): Generator {
    yield 'theme1' => static function (PlatformFixtures $fixtures): Generator {
        $theme = new Theme();

        yield $theme;
        $theme->setId(id: 'theme1');
        $theme->setIsEnabled(isEnabled: true);
        $theme->setPosition(position: 1);
        $theme->setMedia(media: null);
        $theme->setStatus(status: 0);
    };

    yield 'theme2' => static function (PlatformFixtures $fixtures): Generator {
        $theme = new Theme();

        yield $theme;
        $theme->setId(id: 'theme2');
        $theme->setIsEnabled(isEnabled: true);
        $theme->setPosition(position: 1);
        $theme->setMedia(media: null);
        $theme->setStatus(status: 0);
    };
})();
