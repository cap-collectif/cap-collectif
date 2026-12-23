<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\HighlightedEvent;
use Capco\AppBundle\Entity\HighlightedPost;
use Capco\AppBundle\Entity\HighlightedProject;
use Capco\AppBundle\Entity\HighlightedTheme;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Theme;

return (static function (): Generator {
    yield 'highlightedPost1' => static function (PlatformFixtures $fixtures): Generator {
        $highlightedPost = new HighlightedPost();

        yield $highlightedPost;
        $highlightedPost->setPosition(position: 1);
        $highlightedPost->setPost(post: $fixtures->getReference(name: 'post1', class: Post::class));
    };

    yield 'highlightedTheme1' => static function (PlatformFixtures $fixtures): Generator {
        $highlightedTheme = new HighlightedTheme();

        yield $highlightedTheme;
        $highlightedTheme->setPosition(position: 2);
        $highlightedTheme->setTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
    };

    yield 'highlightedProject1' => static function (PlatformFixtures $fixtures): Generator {
        $highlightedProject = new HighlightedProject();

        yield $highlightedProject;
        $highlightedProject->setPosition(position: 3);
        $highlightedProject->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
    };

    yield 'highlightedEvent1' => static function (PlatformFixtures $fixtures): Generator {
        $highlightedEvent = new HighlightedEvent();

        yield $highlightedEvent;
        $highlightedEvent->setPosition(position: 5);
        $highlightedEvent->setEvent(event: $fixtures->getReference(name: 'event1', class: Event::class));
    };
})();
