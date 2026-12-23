<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\FooterSocialNetwork;

return (static function (): Generator {
    yield 'FooterSocialNetwork1' => static function (PlatformFixtures $fixtures): Generator {
        $footerSocialNetwork = new FooterSocialNetwork();

        yield $footerSocialNetwork;
        $footerSocialNetwork->setTitle(title: 'Facebook');
        $footerSocialNetwork->setLink(link: 'https://www.facebook.com/');
        $footerSocialNetwork->setPosition(position: 1);
        $footerSocialNetwork->setIsEnabled(isEnabled: false);
        $footerSocialNetwork->setStyle(style: 'facebook');
    };

    yield 'FooterSocialNetwork2' => static function (PlatformFixtures $fixtures): Generator {
        $footerSocialNetwork = new FooterSocialNetwork();

        yield $footerSocialNetwork;
        $footerSocialNetwork->setTitle(title: 'X');
        $footerSocialNetwork->setLink(link: 'https://x.com/CapCollectif');
        $footerSocialNetwork->setPosition(position: 2);
        $footerSocialNetwork->setIsEnabled(isEnabled: true);
        $footerSocialNetwork->setStyle(style: 'x');
    };

    yield 'FooterSocialNetwork3' => static function (PlatformFixtures $fixtures): Generator {
        $footerSocialNetwork = new FooterSocialNetwork();

        yield $footerSocialNetwork;
        $footerSocialNetwork->setTitle(title: 'Linkedin');
        $footerSocialNetwork->setLink(link: 'https://www.linkedin.com/company/cap-collectif/posts/');
        $footerSocialNetwork->setPosition(position: 3);
        $footerSocialNetwork->setIsEnabled(isEnabled: true);
        $footerSocialNetwork->setStyle(style: 'linkedin');
    };

    yield 'FooterSocialNetwork4' => static function (PlatformFixtures $fixtures): Generator {
        $footerSocialNetwork = new FooterSocialNetwork();

        yield $footerSocialNetwork;
        $footerSocialNetwork->setTitle(title: 'Vimeo');
        $footerSocialNetwork->setLink(link: '#');
        $footerSocialNetwork->setPosition(position: 4);
        $footerSocialNetwork->setIsEnabled(isEnabled: false);
        $footerSocialNetwork->setStyle(style: 'vimeo');
    };

    yield 'FooterSocialNetwork5' => static function (PlatformFixtures $fixtures): Generator {
        $footerSocialNetwork = new FooterSocialNetwork();

        yield $footerSocialNetwork;
        $footerSocialNetwork->setTitle(title: 'Site externe');
        $footerSocialNetwork->setLink(link: '#');
        $footerSocialNetwork->setPosition(position: 5);
        $footerSocialNetwork->setIsEnabled(isEnabled: true);
        $footerSocialNetwork->setStyle(style: 'link-1');
    };

    yield 'FooterSocialNetwork6' => static function (PlatformFixtures $fixtures): Generator {
        $footerSocialNetwork = new FooterSocialNetwork();

        yield $footerSocialNetwork;
        $footerSocialNetwork->setTitle(title: 'Youtube');
        $footerSocialNetwork->setLink(link: 'https://www.youtube.com/watch?v=sHsgK7WUOvU');
        $footerSocialNetwork->setPosition(position: 6);
        $footerSocialNetwork->setIsEnabled(isEnabled: true);
        $footerSocialNetwork->setStyle(style: 'youtube');
    };
})();
