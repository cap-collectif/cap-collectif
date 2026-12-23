<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Styles\BackgroundStyle;

return (static function (): Generator {
    yield 'backgroundStyle1' => static function (PlatformFixtures $fixtures): Generator {
        $backgroundStyle = new BackgroundStyle();

        yield $backgroundStyle;
        $backgroundStyle->setId(id: 'backgroundStyle1');
        $backgroundStyle->setColor(color: '#AADDFF');
        $backgroundStyle->setOpacity(opacity: 0.2);
        $backgroundStyle->setEnabled(enabled: true);
    };

    yield 'backgroundStyle2' => static function (PlatformFixtures $fixtures): Generator {
        $backgroundStyle = new BackgroundStyle();

        yield $backgroundStyle;
        $backgroundStyle->setId(id: 'backgroundStyle2');
        $backgroundStyle->setColor(color: '#F434FF');
        $backgroundStyle->setOpacity(opacity: 0.2);
        $backgroundStyle->setEnabled(enabled: true);
    };

    yield 'backgroundStyle3' => static function (PlatformFixtures $fixtures): Generator {
        $backgroundStyle = new BackgroundStyle();

        yield $backgroundStyle;
        $backgroundStyle->setId(id: 'backgroundStyle3');
        $backgroundStyle->setColor(color: '#2BFF27');
        $backgroundStyle->setOpacity(opacity: 0.2);
        $backgroundStyle->setEnabled(enabled: true);
    };

    yield 'backgroundStyle4' => static function (PlatformFixtures $fixtures): Generator {
        $backgroundStyle = new BackgroundStyle();

        yield $backgroundStyle;
        $backgroundStyle->setId(id: 'backgroundStyle4');
        $backgroundStyle->setColor(color: '#000000');
        $backgroundStyle->setOpacity(opacity: 0.2);
        $backgroundStyle->setEnabled(enabled: true);
    };
})();
