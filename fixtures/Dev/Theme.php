<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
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
        $theme->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-03 00:00:01'));
    };

    yield 'theme2' => static function (PlatformFixtures $fixtures): Generator {
        $theme = new Theme();

        yield $theme;
        $theme->setId(id: 'theme2');
        $theme->setIsEnabled(isEnabled: true);
        $theme->setPosition(position: 2);
        $theme->setStatus(status: 1);
        $theme->setMedia(media: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $theme->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-03 00:00:02'));
    };

    yield 'theme3' => static function (PlatformFixtures $fixtures): Generator {
        $theme = new Theme();

        yield $theme;
        $theme->setId(id: 'theme3');
        $theme->setIsEnabled(isEnabled: true);
        $theme->setPosition(position: 3);
        $theme->setStatus(status: 2);
        $theme->setMedia(media: $fixtures->getReference(name: 'MediaProject2', class: Media::class));
        $theme->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-03 00:00:03'));
    };

    yield 'theme4' => static function (PlatformFixtures $fixtures): Generator {
        $theme = new Theme();

        yield $theme;
        $theme->setId(id: 'theme4');
        $theme->setIsEnabled(isEnabled: true);
        $theme->setMedia(media: null);
        $theme->setPosition(position: 5);
        $theme->setStatus(status: 2);
        $theme->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-03 00:00:04'));
    };
})();
