<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SiteParameter;

return (static function (): Generator {
    yield 'SiteParameterHomePageJumbotronTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.title');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setPosition(position: 100);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterHomePageJumbotronBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.body');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setPosition(position: 110);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterHomePageJumbotronButton' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.button');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setPosition(position: 120);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterHomePageJumbotronButtonLink' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.button_link');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setPosition(position: 130);
        $siteParameter->setType(type: '5');
    };

    yield 'SiteParameterFooterTextTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'footer.text.title');
        $siteParameter->setCategory(category: 'pages.footer');
        $siteParameter->setPosition(position: 200);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterFooterTextBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'footer.text.body');
        $siteParameter->setCategory(category: 'pages.footer');
        $siteParameter->setPosition(position: 210);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterHomepageJumbotronMargin' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.margin');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setValue(value: 100);
        $siteParameter->setType(type: '9');
    };

    yield 'SiteParameterProjectsJumbotronTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'projects.jumbotron.title');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setPosition(position: 300);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterProjectsJumbotronBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'projects.jumbotron.body');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setPosition(position: 310);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterProjectsContentBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'projects.content.body');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setPosition(position: 320);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterThemesJumbotronTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.jumbotron.title');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setPosition(position: 500);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterThemesJumbotronBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.jumbotron.body');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setPosition(position: 510);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterThemesContentBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.content.body');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setPosition(position: 520);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterContactJumbotronBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.jumbotron.body');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setPosition(position: 600);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterContactContentBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.content.body');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setPosition(position: 610);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterContactContentAddress' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.content.address');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setPosition(position: 620);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterContactContentPhone' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.content.phone_number');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setValue(value: '01 86 95 95 59');
        $siteParameter->setPosition(position: 630);
        $siteParameter->setType(type: '7');
    };

    yield 'SiteParameterProjectsPagination' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'projects.pagination');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setValue(value: 16);
        $siteParameter->setPosition(position: 700);
        $siteParameter->setType(type: '2');
    };

    yield 'SiteParameterThemesPagination' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.pagination');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setValue(value: 0);
        $siteParameter->setPosition(position: 720);
        $siteParameter->setType(type: '2');
    };

    yield 'SiteParameterContributorsPagination' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contributors.pagination');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setValue(value: 18);
        $siteParameter->setPosition(position: 730);
        $siteParameter->setType(type: '2');
    };

    yield 'SiteParameterAdminNotificationReceiveAddress' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'admin.mail.notifications.receive_address');
        $siteParameter->setCategory(category: 'settings.notifications');
        $siteParameter->setValue(value: 'dev@cap-collectif.com');
        $siteParameter->setPosition(position: 1);
        $siteParameter->setType(type: '4');
    };

    yield 'SiteParameterAdminMailContact' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'admin.mail.contact');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setValue(value: 'coucou@cap-collectif.com');
        $siteParameter->setPosition(position: 910);
        $siteParameter->setType(type: '4');
    };

    yield 'SiteParameterSitename' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'global.site.fullname');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setPosition(position: 1);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterOrganizationName' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'global.site.organization_name');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setPosition(position: 2);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterCommunicationFrom' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'global.site.communication_from');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setPosition(position: 2);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterBlogPaginationSize' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'blog.pagination.size');
        $siteParameter->setCategory(category: 'pages.blog');
        $siteParameter->setValue(value: 10);
        $siteParameter->setPosition(position: 780);
        $siteParameter->setType(type: '2');
    };

    yield 'SiteParameterBlogJumbotronBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'blog.jumbotron.body');
        $siteParameter->setCategory(category: 'pages.blog');
        $siteParameter->setPosition(position: 760);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterBlogJumbotronTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'blog.jumbotron.title');
        $siteParameter->setCategory(category: 'pages.blog');
        $siteParameter->setPosition(position: 750);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterBlogDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'blog.content.body');
        $siteParameter->setCategory(category: 'pages.blog');
        $siteParameter->setPosition(position: 770);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterScript' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'global.site.embed_js');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 3);
        $siteParameter->setType(type: '3');
        $siteParameter->setHelpText(helpText: 'admin.help.site_parameter.js');
    };

    yield 'SiteParameterLoginTop' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'login.text.top');
        $siteParameter->setCategory(category: 'pages.login');
        $siteParameter->setPosition(position: 250);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterLoginBottom' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'login.text.bottom');
        $siteParameter->setCategory(category: 'pages.login');
        $siteParameter->setPosition(position: 251);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterEventTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'events.jumbotron.title');
        $siteParameter->setCategory(category: 'pages.events');
        $siteParameter->setPosition(position: 301);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterEventContentPage' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'events.content.body');
        $siteParameter->setCategory(category: 'pages.events');
        $siteParameter->setPosition(position: 303);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterHomepageDarkening' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.darken');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setValue(value: true);
        $siteParameter->setPosition(position: 160);
        $siteParameter->setType(type: '8');
    };

    yield 'SiteParameterMembersPaginationSize' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.pagination.size');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setValue(value: 16);
        $siteParameter->setPosition(position: 783);
        $siteParameter->setType(type: '2');
    };

    yield 'SiteParameterMembersJumbotronBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.jumbotron.body');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 781);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterMembersJumbotronTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.jumbotron.title');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setPosition(position: 780);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterMembersContentBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.content.body');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 782);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterEmailSenderName' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'admin.mail.notifications.send_name');
        $siteParameter->setCategory(category: 'settings.notifications');
        $siteParameter->setValue(value: 'Cap Collectif');
        $siteParameter->setPosition(position: 2);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterEmailAddress' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'admin.mail.notifications.send_address');
        $siteParameter->setCategory(category: 'settings.notifications');
        $siteParameter->setValue(value: 'assistance@cap-collectif.com');
        $siteParameter->setPosition(position: 3);
        $siteParameter->setType(type: '4');
    };

    yield 'SiteParameterShieldText' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'shield.introduction');
        $siteParameter->setCategory(category: 'pages.shield');
        $siteParameter->setPosition(position: 2);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterTimezone' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'global.timezone');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setValue(value: 'Europe/Paris');
        $siteParameter->setPosition(position: 2);
        $siteParameter->setType(type: '9');
    };

    yield 'SiteParameterMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.metadescription');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setPosition(position: 101);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterHomeCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.customcode');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 102);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterRegistrationCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'registration.customcode');
        $siteParameter->setCategory(category: 'pages.registration');
        $siteParameter->setValue(value: '<script>if(typeof fbq !== \'undefined\'){fbq(\'track\', \'CompleteRegistration\');}console.log(\'Facebook pixel - activated\'); </script><noscript><img height=\'1\' width=\'1\' style=\'display:none\' src=\'https://www.facebook.com/tr?id=1133038790219319&ev=PageView&noscript=1\' /></noscript>');
        $siteParameter->setPosition(position: 102);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterEventMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'event.metadescription');
        $siteParameter->setCategory(category: 'pages.events');
        $siteParameter->setPosition(position: 304);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterEventCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'event.customcode');
        $siteParameter->setCategory(category: 'pages.events');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 305);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterBlogMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'blog.metadescription');
        $siteParameter->setCategory(category: 'pages.blog');
        $siteParameter->setPosition(position: 790);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterBlogCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'blog.customcode');
        $siteParameter->setCategory(category: 'pages.blog');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 791);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterThemesMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.metadescription');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setPosition(position: 521);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterThemesCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.customcode');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 522);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterProjectsMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'projects.metadescription');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setPosition(position: 321);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterProjectsCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'projects.customcode');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 322);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterMembersMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.metadescription');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setPosition(position: 783);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterMembersCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.customcode');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 784);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterContactMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.metadescription');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setPosition(position: 621);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterContactCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.customcode');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 622);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterCharterContent' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'charter.body');
        $siteParameter->setCategory(category: 'pages.charter');
        $siteParameter->setPosition(position: 1);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterScriptAnalytic' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'snalytical-tracking-scripts-on-all-pages');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setValue(value: '<script>console.log(\'Analytic script started (require analytic cookie consent)\');</script>');
        $siteParameter->setPosition(position: 3);
        $siteParameter->setType(type: '3');
        $siteParameter->setHelpText(helpText: 'for-analytical-scripts-only  script-desactivatable-by-user');
    };

    yield 'SiteParameterScriptAdvertising' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'ad-scripts-on-all-pages');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setValue(value: '<script>console.log(\'Advertising script started (require advertising cookie consent)\');</script><noscript><div class=\'classname-set-by-advertising-cookie\'><img height=\'1\' width=\'1\' style=\'display:none\' src=null /><img height=\'1\' width=\'1\' style=\'display:none\' src=null /></div></noscript>');
        $siteParameter->setPosition(position: 3);
        $siteParameter->setType(type: '3');
        $siteParameter->setHelpText(helpText: 'reserved-for-ad-scripts  script-desactivatable-by-user');
    };

    yield 'SiteParameterProposalPagination' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'proposal.pagination');
        $siteParameter->setCategory(category: 'settings.performance');
        $siteParameter->setValue(value: 50);
        $siteParameter->setPosition(position: 1);
        $siteParameter->setType(type: '2');
    };

    yield 'SiteParameterCookies' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'cookies-list');
        $siteParameter->setCategory(category: 'pages.cookies');
        $siteParameter->setPosition(position: 3);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterPrivacy' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'privacy-policy');
        $siteParameter->setCategory(category: 'pages.privacy');
        $siteParameter->setPosition(position: 4);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterLegal' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'legal-mentions');
        $siteParameter->setCategory(category: 'pages.legal');
        $siteParameter->setPosition(position: 5);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterHomePageShareButton' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.share_button');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setValue(value: true);
        $siteParameter->setPosition(position: 120);
        $siteParameter->setType(type: '8');
    };

    yield 'SiteParameterContactTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.title');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setPosition(position: 600);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterEventsMapCountry' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'events.map.country');
        $siteParameter->setCategory(category: 'pages.events');
        $siteParameter->setValue(value: 'FR');
        $siteParameter->setPosition(position: 0);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterAdminHotJarId' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'admin.analytics.hotjarid');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setValue(value: null);
        $siteParameter->setPosition(position: 10);
        $siteParameter->setType(type: '0');
    };
})();
