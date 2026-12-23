<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SiteColor;

return (static function (): Generator {
    yield 'SiteColor1' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.body.bg');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 1);
    };

    yield 'SiteColor2' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.body.text');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#333333');
        $siteColor->setPosition(position: 2);
    };

    yield 'SiteColor3' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.header.bg');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#333333');
        $siteColor->setPosition(position: 3);
    };

    yield 'SiteColor41' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.header.title');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 4);
    };

    yield 'SiteColor42' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.home.bg');
        $siteColor->setCategory(category: 'pages.homepage');
        $siteColor->setValue(value: '#006CE0');
        $siteColor->setPosition(position: 1);
    };

    yield 'SiteColor43' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.home.title');
        $siteColor->setCategory(category: 'pages.homepage');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 1);
    };

    yield 'SiteColor4' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.header.text');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 4);
    };

    yield 'SiteColor5' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.header2.bg');
        $siteColor->setCategory(category: 'pages.homepage');
        $siteColor->setValue(value: '#006CE0');
        $siteColor->setPosition(position: 5);
    };

    yield 'SiteColor6' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.header2.text');
        $siteColor->setCategory(category: 'pages.homepage');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 6);
    };

    yield 'SiteColor7' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.header2.title');
        $siteColor->setCategory(category: 'pages.homepage');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 7);
    };

    yield 'SiteColor8' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.btn.bg');
        $siteColor->setCategory(category: 'pages.homepage');
        $siteColor->setValue(value: '#00A3FF');
        $siteColor->setPosition(position: 8);
    };

    yield 'SiteColor9' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.btn.text');
        $siteColor->setCategory(category: 'pages.homepage');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 9);
    };

    yield 'SiteColor10' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.h1');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setPosition(position: 10);
    };

    yield 'SiteColor11' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.h2');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#c94604');
        $siteColor->setPosition(position: 11);
    };

    yield 'SiteColor12' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.h3');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#0614b3');
        $siteColor->setPosition(position: 12);
    };

    yield 'SiteColor13' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.h4');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setPosition(position: 13);
    };

    yield 'SiteColor14' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.h5');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setPosition(position: 14);
    };

    yield 'SiteColor15' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.h6');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setPosition(position: 15);
    };

    yield 'SiteColor16' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.btn.primary.bg');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#006CE0');
        $siteColor->setPosition(position: 16);
    };

    yield 'SiteColor17' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.btn.primary.text');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 17);
    };

    yield 'SiteColor171' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.btn.ghost.hover');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 17);
    };

    yield 'SiteColor172' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.btn.ghost.base');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#006CE0');
        $siteColor->setPosition(position: 17);
    };

    yield 'SiteColor18' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.link.default');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ff4d00');
        $siteColor->setPosition(position: 18);
    };

    yield 'SiteColor19' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.link.hover');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#c24506');
        $siteColor->setPosition(position: 19);
    };

    yield 'SiteColor20' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.footer.text');
        $siteColor->setCategory(category: 'pages.footer');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 20);
    };

    yield 'SiteColor21' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.footer.bg');
        $siteColor->setCategory(category: 'pages.footer');
        $siteColor->setValue(value: '#333333');
        $siteColor->setPosition(position: 21);
    };

    yield 'SiteColor22' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.footer2.text');
        $siteColor->setCategory(category: 'pages.footer');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 22);
    };

    yield 'SiteColor23' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.footer2.bg');
        $siteColor->setCategory(category: 'pages.footer');
        $siteColor->setValue(value: '#006CE0');
        $siteColor->setPosition(position: 23);
    };

    yield 'SiteColor24' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.section.bg');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#f6f6f6');
        $siteColor->setPosition(position: 2);
    };

    yield 'SiteColor25' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.section.text');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#000000');
        $siteColor->setPosition(position: 2);
    };

    yield 'SiteColor26' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.main_menu.text');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#000000');
        $siteColor->setPosition(position: 24);
    };

    yield 'SiteColor27' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.main_menu.text_active');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 25);
    };

    yield 'SiteColor28' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.main_menu.text_hover');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 25);
    };

    yield 'SiteColor29' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.main_menu.bg');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 26);
    };

    yield 'SiteColor30' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.main_menu.bg_active');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#e06100');
        $siteColor->setPosition(position: 27);
    };

    yield 'SiteColor31' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.footer.title');
        $siteColor->setCategory(category: 'pages.footer');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 21);
    };

    yield 'SiteColor32' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.user.vip.bg');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#F7F7F7');
        $siteColor->setPosition(position: 28);
    };

    yield 'SiteColor33' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.votes_bar.bg');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#475463');
        $siteColor->setPosition(position: 29);
    };

    yield 'SiteColor34' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.votes_bar.text');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#ffffff');
        $siteColor->setPosition(position: 30);
    };

    yield 'SiteColor35' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.votes_bar.border');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#E7E7E7');
        $siteColor->setPosition(position: 31);
    };

    yield 'SiteColor36' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.votes_bar.btn.bg');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#FFFFFF');
        $siteColor->setPosition(position: 32);
    };

    yield 'SiteColor37' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.votes_bar.btn.text');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#000000');
        $siteColor->setPosition(position: 33);
    };

    yield 'SiteColor38' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.bg.primary');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#e3e3e3');
        $siteColor->setPosition(position: 34);
    };

    yield 'SiteColor39' => static function (PlatformFixtures $fixtures): Generator {
        $siteColor = new SiteColor();

        yield $siteColor;
        $siteColor->setKeyname(keyname: 'color.sub.menu.background');
        $siteColor->setCategory(category: 'settings.appearance');
        $siteColor->setValue(value: '#e08e00');
        $siteColor->setPosition(position: 35);
    };
})();
