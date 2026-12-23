<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Styles\BorderStyle;

return (static function (): Generator {
    yield 'borderStyle1' => static function (PlatformFixtures $fixtures): Generator {
        $borderStyle = new BorderStyle();

        yield $borderStyle;
        $borderStyle->setId(id: 'borderStyle1');
        $borderStyle->setColor(color: '#AADDFF');
        $borderStyle->setSize(size: 1);
        $borderStyle->setOpacity(opacity: 1);
        $borderStyle->setEnabled(enabled: true);
    };

    yield 'borderStyle2' => static function (PlatformFixtures $fixtures): Generator {
        $borderStyle = new BorderStyle();

        yield $borderStyle;
        $borderStyle->setId(id: 'borderStyle2');
        $borderStyle->setColor(color: '#F434FF');
        $borderStyle->setSize(size: 1);
        $borderStyle->setOpacity(opacity: 1);
        $borderStyle->setEnabled(enabled: true);
    };

    yield 'borderStyle3' => static function (PlatformFixtures $fixtures): Generator {
        $borderStyle = new BorderStyle();

        yield $borderStyle;
        $borderStyle->setId(id: 'borderStyle3');
        $borderStyle->setColor(color: '#2BFF27');
        $borderStyle->setSize(size: 1);
        $borderStyle->setOpacity(opacity: 1);
        $borderStyle->setEnabled(enabled: true);
    };

    yield 'borderStyle4' => static function (PlatformFixtures $fixtures): Generator {
        $borderStyle = new BorderStyle();

        yield $borderStyle;
        $borderStyle->setId(id: 'borderStyle4');
        $borderStyle->setColor(color: '#000000');
        $borderStyle->setSize(size: 1);
        $borderStyle->setOpacity(opacity: 1);
        $borderStyle->setEnabled(enabled: true);
    };
})();
