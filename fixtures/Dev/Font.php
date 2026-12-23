<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Font;

return (static function (): Generator {
    yield 'fontOpenSans' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'openSansFont');
        $font->setName(name: 'Open Sans');
        $font->setFamilyName(familyName: 'OpenSans, Arial, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: true);
        $font->setUseAsBody(value: true);
    };

    yield 'fontHelveticaNeue' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'helveticaNeueFont');
        $font->setName(name: 'Helvetica Neue');
        $font->setFamilyName(familyName: 'Helvetica Neue, Helvetica, Arial, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontHelvetica' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'helveticaFont');
        $font->setName(name: 'Helvetica');
        $font->setFamilyName(familyName: 'Helvetica, Arial, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontArial' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'arialFont');
        $font->setName(name: 'Arial');
        $font->setFamilyName(familyName: 'Arial, Helvetica, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontTahoma' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'tahomaFont');
        $font->setName(name: 'Tahoma');
        $font->setFamilyName(familyName: 'Tahoma, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontGeneva' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'genevaFont');
        $font->setName(name: 'Geneva');
        $font->setFamilyName(familyName: 'Geneva, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontTrebuchet' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'trebuchetFont');
        $font->setName(name: 'Trebuchet MS');
        $font->setFamilyName(familyName: '"Trebuchet MS", Helvetica, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontVerdana' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'verdanaFont');
        $font->setName(name: 'Verdana');
        $font->setFamilyName(familyName: 'Verdana, Geneva, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontGeorgia' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'georgiaFont');
        $font->setName(name: 'Georgia');
        $font->setFamilyName(familyName: 'Georgia, serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontPalatinoLinotype' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'palatinoLinotypeFont');
        $font->setName(name: 'Palatino Linotype');
        $font->setFamilyName(familyName: '"Palatino Linotype", serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontBook' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'bookFont');
        $font->setName(name: 'Book Antiqua');
        $font->setFamilyName(familyName: '"Book Antiqua", serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontPalatino' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'palatinoFont');
        $font->setName(name: 'Palatino');
        $font->setFamilyName(familyName: 'Palatino, serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontTimesNewRoman' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'timesNewRomanFont');
        $font->setName(name: 'Times New Roman');
        $font->setFamilyName(familyName: '"Times New Roman", serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontTimes' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'timesFont');
        $font->setName(name: 'Times');
        $font->setFamilyName(familyName: 'Times, serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontCourierNew' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'courierNewFont');
        $font->setName(name: 'Courier New');
        $font->setFamilyName(familyName: '"Courier New", monospace');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };

    yield 'fontCourier' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'courierFont');
        $font->setName(name: 'Courier');
        $font->setFamilyName(familyName: 'Courier, monospace');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: false);
        $font->setUseAsBody(value: false);
    };
})();
