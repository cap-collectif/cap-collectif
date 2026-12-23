<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Page;

return (static function (): Generator {
    yield 'page2' => static function (PlatformFixtures $fixtures): Generator {
        $page = new Page();

        yield $page;
        $page->setIsEnabled(isEnabled: false);
    };
})();
