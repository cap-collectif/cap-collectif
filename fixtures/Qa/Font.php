<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Font;

return (static function (): Generator {
    yield 'customQAFont' => static function (PlatformFixtures $fixtures): Generator {
        $font = new Font();

        yield $font;
        $font->setId(id: 'customQAFont');
        $font->setName(name: 'QA Font');
        $font->setFamilyName(familyName: 'OpenSans, Arial, sans-serif');
        $font->setIsCustom(isCustom: false);
        $font->setUseAsHeading(value: true);
        $font->setUseAsBody(value: true);
    };
})();
