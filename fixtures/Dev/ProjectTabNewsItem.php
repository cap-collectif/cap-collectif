<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\ProjectTabNews;
use Capco\AppBundle\Entity\ProjectTabNewsItem;

return (static function (): Generator {
    yield 'projectTabNewsItem1' => static function (PlatformFixtures $fixtures): Generator {
        $projectTabNewsItem = new ProjectTabNewsItem();

        yield $projectTabNewsItem;
        $projectTabNewsItem->setId(id: 'projectTabNewsItem1');
        $projectTabNewsItem->setProjectTab(projectTab: $fixtures->getReference(name: 'projectTabNewsP1', class: ProjectTabNews::class));
        $projectTabNewsItem->setPost(post: $fixtures->getReference(name: 'post2', class: Post::class));
        $projectTabNewsItem->setPosition(position: 1);
    };

    yield 'projectTabNewsItem2' => static function (PlatformFixtures $fixtures): Generator {
        $projectTabNewsItem = new ProjectTabNewsItem();

        yield $projectTabNewsItem;
        $projectTabNewsItem->setId(id: 'projectTabNewsItem2');
        $projectTabNewsItem->setProjectTab(projectTab: $fixtures->getReference(name: 'projectTabNewsP1', class: ProjectTabNews::class));
        $projectTabNewsItem->setPost(post: $fixtures->getReference(name: 'post1', class: Post::class));
        $projectTabNewsItem->setPosition(position: 2);
    };
})();
