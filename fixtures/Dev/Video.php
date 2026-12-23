<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Video;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'video1' => static function (PlatformFixtures $fixtures): Generator {
        $video = new Video();

        yield $video;
        $video->setIsEnabled(isEnabled: true);
        $video->setPosition(position: 2);
        $video->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $video->setMedia(media: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $video->setLink(link: 'https://www.youtube.com/embed/gwuLVLwMjuA?autoplay=1');
    };

    yield 'video2' => static function (PlatformFixtures $fixtures): Generator {
        $video = new Video();

        yield $video;
        $video->setIsEnabled(isEnabled: true);
        $video->setPosition(position: 3);
        $video->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $video->setMedia(media: $fixtures->getReference(name: 'MediaProjectImageVideo', class: Media::class));
        $video->setLink(link: 'https://www.youtube.com/embed/A3PDXmYoF5U?autoplay=1');
    };

    yield 'video3' => static function (PlatformFixtures $fixtures): Generator {
        $video = new Video();

        yield $video;
        $video->setIsEnabled(isEnabled: true);
        $video->setPosition(position: 1);
        $video->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $video->setMedia(media: $fixtures->getReference(name: 'MediaProject3', class: Media::class));
        $video->setLink(link: 'https://www.youtube.com/embed/A3PDXmYoF5U?autoplay=1');
    };

    yield 'video4' => static function (PlatformFixtures $fixtures): Generator {
        $video = new Video();

        yield $video;
        $video->setIsEnabled(isEnabled: true);
        $video->setPosition(position: 4);
        $video->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $video->setMedia(media: $fixtures->getReference(name: 'MediaProject5', class: Media::class));
        $video->setLink(link: 'https://www.youtube.com/embed/gwuLVLwMjuA?autoplay=1');
    };

    yield 'video5' => static function (PlatformFixtures $fixtures): Generator {
        $video = new Video();

        yield $video;
        $video->setIsEnabled(isEnabled: true);
        $video->setPosition(position: 5);
        $video->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $video->setMedia(media: $fixtures->getReference(name: 'MediaProject6', class: Media::class));
        $video->setLink(link: 'https://www.youtube.com/embed/A3PDXmYoF5U?autoplay=1');
    };

    yield 'video6' => static function (PlatformFixtures $fixtures): Generator {
        $video = new Video();

        yield $video;
        $video->setIsEnabled(isEnabled: true);
        $video->setPosition(position: 6);
        $video->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $video->setMedia(media: $fixtures->getReference(name: 'MediaProject7', class: Media::class));
        $video->setLink(link: 'https://www.youtube.com/embed/A3PDXmYoF5U?autoplay=1');
    };
})();
