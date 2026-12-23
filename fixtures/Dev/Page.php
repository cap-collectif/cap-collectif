<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Page;

return (static function (): Generator {
    yield 'page1' => static function (PlatformFixtures $fixtures): Generator {
        $page = new Page();

        yield $page;
        $page->setId(id: 'page1');
        $page->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-21 04:00:00'));
        $page->setCustomCode(customCode: '&lt;Custom code&lt;/div&gt;');
        $page->setMedia(media: $fixtures->getReference(name: 'GiecLogo', class: Media::class));
        $page->setCover(cover: $fixtures->getReference(name: 'GiecLogo', class: Media::class));
    };

    yield 'page2' => static function (PlatformFixtures $fixtures): Generator {
        $page = new Page();

        yield $page;
        $page->setId(id: 'page2');
        $page->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-21 05:00:00'));
    };
})();
