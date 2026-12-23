<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\SiteImage;

return (static function (): Generator {
    yield 'SiteImage1' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'image.logo');
        $siteImage->setCategory(category: 'settings.appearance');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Logo', class: Media::class));
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 1);
    };

    yield 'SiteImage2' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'image.header');
        $siteImage->setCategory(category: 'pages.homepage');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Header', class: Media::class));
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 2);
    };

    yield 'SiteImage3' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'homepage.picto');
        $siteImage->setCategory(category: 'pages.homepage');
        $siteImage->setIsEnabled(isEnabled: false);
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setPosition(position: 3);
    };

    yield 'SiteImage4' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'image.default_avatar');
        $siteImage->setCategory(category: 'settings.appearance');
        $siteImage->setMedia(media: null);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 4);
    };

    yield 'SiteImage5' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'image.votes_bar');
        $siteImage->setCategory(category: 'settings.appearance');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'MediaVotesBar', class: Media::class));
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 5);
    };

    yield 'SiteImageShield' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'image.shield');
        $siteImage->setCategory(category: 'pages.shield');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Logo', class: Media::class));
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 1);
    };

    yield 'SiteImageBlogPicto' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'blog.picto');
        $siteImage->setCategory(category: 'pages.blog');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Picto', class: Media::class));
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 6);
    };

    yield 'SiteImageEventPicto' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'events.picto');
        $siteImage->setCategory(category: 'pages.events');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Picto', class: Media::class));
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 7);
    };

    yield 'SiteImageIdeasPicto' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'ideas.picto');
        $siteImage->setCategory(category: 'pages.ideas');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Picto', class: Media::class));
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 8);
    };

    yield 'SiteImageThemesPicto' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'themes.picto');
        $siteImage->setCategory(category: 'pages.themes');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Picto', class: Media::class));
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 9);
    };

    yield 'SiteImageProjectsPicto' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'projects.picto');
        $siteImage->setCategory(category: 'pages.projects');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Picto', class: Media::class));
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 10);
    };

    yield 'SiteImageMembersPicto' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'members.picto');
        $siteImage->setCategory(category: 'pages.members');
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 11);
    };

    yield 'SiteImageContactPicto' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'contact.picto');
        $siteImage->setCategory(category: 'pages.contact');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Picto', class: Media::class));
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 12);
    };

    yield 'SiteImageTrashIdeasPicto' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'ideas_trash.picto');
        $siteImage->setCategory(category: 'pages.ideas_trash');
        $siteImage->setMedia(media: $fixtures->getReference(name: 'Picto', class: Media::class));
        $siteImage->setIsSocialNetworkThumbnail(isSocialNetworkThumbnail: true);
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 13);
    };

    yield 'SiteImageSiteFavicon' => static function (PlatformFixtures $fixtures): Generator {
        $siteImage = new SiteImage();

        yield $siteImage;
        $siteImage->setKeyname(keyname: 'favicon');
        $siteImage->setCategory(category: 'global');
        $siteImage->setIsEnabled(isEnabled: true);
        $siteImage->setPosition(position: 1);
    };
})();
