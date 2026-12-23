<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\SocialNetwork;

return (static function (): Generator {
    yield 'SocialNetwork1' => static function (PlatformFixtures $fixtures): Generator {
        $socialNetwork = new SocialNetwork();

        yield $socialNetwork;
        $socialNetwork->setTitle(title: 'Facebook');
        $socialNetwork->setLink(link: 'http://facebook.com');
        $socialNetwork->setPosition(position: 1);
        $socialNetwork->setIsEnabled(isEnabled: true);
        $socialNetwork->setMedia(media: $fixtures->getReference(name: 'MediaFacebook', class: Media::class));
    };

    yield 'SocialNetwork2' => static function (PlatformFixtures $fixtures): Generator {
        $socialNetwork = new SocialNetwork();

        yield $socialNetwork;
        $socialNetwork->setTitle(title: 'X');
        $socialNetwork->setLink(link: 'http://x.com');
        $socialNetwork->setPosition(position: 2);
        $socialNetwork->setIsEnabled(isEnabled: true);
        $socialNetwork->setMedia(media: $fixtures->getReference(name: 'MediaX', class: Media::class));
    };

    yield 'SocialNetwork3' => static function (PlatformFixtures $fixtures): Generator {
        $socialNetwork = new SocialNetwork();

        yield $socialNetwork;
        $socialNetwork->setTitle(title: 'Linkedin');
        $socialNetwork->setLink(link: 'http://linkedin.com');
        $socialNetwork->setPosition(position: 3);
        $socialNetwork->setIsEnabled(isEnabled: true);
        $socialNetwork->setMedia(media: $fixtures->getReference(name: 'MediaLinkedIn', class: Media::class));
    };

    yield 'SocialNetwork4' => static function (PlatformFixtures $fixtures): Generator {
        $socialNetwork = new SocialNetwork();

        yield $socialNetwork;
        $socialNetwork->setTitle(title: 'Flickr');
        $socialNetwork->setLink(link: 'http://flickr.com');
        $socialNetwork->setPosition(position: 4);
        $socialNetwork->setIsEnabled(isEnabled: true);
        $socialNetwork->setMedia(media: $fixtures->getReference(name: 'MediaFlickr', class: Media::class));
    };

    yield 'SocialNetwork5' => static function (PlatformFixtures $fixtures): Generator {
        $socialNetwork = new SocialNetwork();

        yield $socialNetwork;
        $socialNetwork->setTitle(title: 'Flux RSS');
        $socialNetwork->setLink(link: 'http://jolicode.com/blog/');
        $socialNetwork->setPosition(position: 5);
        $socialNetwork->setIsEnabled(isEnabled: true);
        $socialNetwork->setMedia(media: $fixtures->getReference(name: 'MediaRSS', class: Media::class));
    };

    yield 'SocialNetwork6' => static function (PlatformFixtures $fixtures): Generator {
        $socialNetwork = new SocialNetwork();

        yield $socialNetwork;
        $socialNetwork->setTitle(title: 'Google');
        $socialNetwork->setLink(link: 'https://plus.google.com/');
        $socialNetwork->setPosition(position: 6);
        $socialNetwork->setIsEnabled(isEnabled: true);
        $socialNetwork->setMedia(media: $fixtures->getReference(name: 'MediaGooglePlus', class: Media::class));
    };

    yield 'SocialNetwork7' => static function (PlatformFixtures $fixtures): Generator {
        $socialNetwork = new SocialNetwork();

        yield $socialNetwork;
        $socialNetwork->setTitle(title: 'Cap Collectif');
        $socialNetwork->setLink(link: 'http://www.cap-collectif.com/');
        $socialNetwork->setPosition(position: 8);
        $socialNetwork->setIsEnabled(isEnabled: true);
        $socialNetwork->setMedia(media: $fixtures->getReference(name: 'MediaCapcoSite', class: Media::class));
    };

    yield 'SocialNetwork8' => static function (PlatformFixtures $fixtures): Generator {
        $socialNetwork = new SocialNetwork();

        yield $socialNetwork;
        $socialNetwork->setTitle(title: 'Instagram');
        $socialNetwork->setLink(link: 'https://www.instagram.com/coucou.capco/');
        $socialNetwork->setPosition(position: 7);
        $socialNetwork->setIsEnabled(isEnabled: true);
        $socialNetwork->setMedia(media: $fixtures->getReference(name: 'MediaInstagram', class: Media::class));
    };
})();
