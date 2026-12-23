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
        $siteParameter->setValue(value: 'Participer');
        $siteParameter->setPosition(position: 120);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterHomePageJumbotronButtonLink' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.button_link');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setValue(value: '/projects');
        $siteParameter->setPosition(position: 130);
        $siteParameter->setType(type: '5');
    };

    yield 'SiteParameterFooterTextTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'footer.text.title');
        $siteParameter->setCategory(category: 'pages.footer');
        $siteParameter->setValue(value: 'À propos');
        $siteParameter->setPosition(position: 200);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterFooterTextBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'footer.text.body');
        $siteParameter->setCategory(category: 'pages.footer');
        $siteParameter->setValue(value: 'Ce site participatif a été réalisé grâce à la plateforme innovante de participation <a href="http://www.cap-collectif.com">Cap Collectif</a>, selon les principes de la <a href="http://fr.wikipedia.org/wiki/Gouvernement_ouvert">démocratie ouverte</a>.');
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
        $siteParameter->setValue(value: 'Projets participatifs');
        $siteParameter->setPosition(position: 300);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterProjectsJumbotronBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'projects.jumbotron.body');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setValue(value: 'Retrouvez ici les différents projets');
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
        $siteParameter->setValue(value: 'Thèmes');
        $siteParameter->setPosition(position: 500);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterThemesJumbotronBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.jumbotron.body');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setValue(value: '&lt;p&gt;' . $fixtures->faker->text(100) . '&lt;p&gt;');
        $siteParameter->setPosition(position: 510);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterThemesContentBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.content.body');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setValue(value: '&lt;p&gt;' . $fixtures->faker->text(100) . '&lt;p&gt;');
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
        $siteParameter->setValue(value: '<p>Une remarque, un avis à partager, ou une demande d’informations supplémentaires ? Nous vous invitons à compléter le formulaire ci-dessous. Nous nous engageons à vous répondre dans les meilleurs délais.</p>');
        $siteParameter->setPosition(position: 610);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterContactContentAddress' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.content.address');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setValue(value: '<p>Cap Collectif<br>2 Rue Neuve Saint-Pierre<br>75004 Paris.</p>');
        $siteParameter->setPosition(position: 620);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterContactContentPhone' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.content.phone_number');
        $siteParameter->setCategory(category: 'pages.contact');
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

    yield 'SiteParameterHomePageJumbotronBody7' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'signin.cgu.name');
        $siteParameter->setCategory(category: 'pages.registration');
        $siteParameter->setValue(value: 'la charte');
        $siteParameter->setPosition(position: 800);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterHomePageJumbotronBody8' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'signin.cgu.link');
        $siteParameter->setCategory(category: 'pages.registration');
        $siteParameter->setValue(value: '/pages/charte');
        $siteParameter->setPosition(position: 810);
        $siteParameter->setType(type: '5');
    };

    yield 'SiteParameterRegistrationCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'registration.customcode');
        $siteParameter->setCategory(category: 'pages.registration');
        $siteParameter->setPosition(position: 102);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterAdminNotificationReceiveAddress' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'admin.mail.notifications.receive_address');
        $siteParameter->setCategory(category: 'settings.notifications');
        $siteParameter->setValue(value: 'assistance@cap-collectif.com');
        $siteParameter->setPosition(position: 1);
        $siteParameter->setType(type: '4');
    };

    yield 'SiteParameterAdminMailContact' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'admin.mail.contact');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setValue(value: 'assistance@cap-collectif.com');
        $siteParameter->setPosition(position: 910);
        $siteParameter->setType(type: '4');
    };

    yield 'SiteParameterSitename' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'global.site.fullname');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setValue(value: 'Projet participatif');
        $siteParameter->setPosition(position: 1);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterOrganizationName' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'global.site.organization_name');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setValue(value: 'Cap Collectif');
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
        $siteParameter->setValue(value: 'Retrouvez ici les derniers articles');
        $siteParameter->setPosition(position: 760);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterBlogJumbotronTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'blog.jumbotron.title');
        $siteParameter->setCategory(category: 'pages.blog');
        $siteParameter->setValue(value: 'Actualités');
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
        $siteParameter->setPosition(position: 3);
        $siteParameter->setType(type: '3');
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
        $siteParameter->setValue(value: 'Évènements');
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
        $siteParameter->setPosition(position: 781);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterMembersJumbotronTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.jumbotron.title');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setValue(value: 'Liste des inscrits');
        $siteParameter->setPosition(position: 780);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterMembersContentBody' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.content.body');
        $siteParameter->setCategory(category: 'pages.members');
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

    yield 'SiteParameterEventMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'event.metadescription');
        $siteParameter->setCategory(category: 'pages.events');
        $siteParameter->setPosition(position: 304);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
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

    yield 'SiteParameterThemesMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.metadescription');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setPosition(position: 521);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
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

    yield 'SiteParameterMembersMetaDescription' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.metadescription');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setPosition(position: 783);
        $siteParameter->setIsSocialNetworkDescription(isSocialNetworkDescription: true);
        $siteParameter->setType(type: '0');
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

    yield 'SiteParameterHomeCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.customcode');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setPosition(position: 102);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterEventCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'event.customcode');
        $siteParameter->setCategory(category: 'pages.events');
        $siteParameter->setPosition(position: 305);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterBlogCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'blog.customcode');
        $siteParameter->setCategory(category: 'pages.blog');
        $siteParameter->setPosition(position: 791);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterThemesCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'themes.customcode');
        $siteParameter->setCategory(category: 'pages.themes');
        $siteParameter->setPosition(position: 522);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterProjectsCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'projects.customcode');
        $siteParameter->setCategory(category: 'pages.projects');
        $siteParameter->setPosition(position: 322);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterMembersCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'members.customcode');
        $siteParameter->setCategory(category: 'pages.members');
        $siteParameter->setPosition(position: 784);
        $siteParameter->setType(type: '3');
    };

    yield 'SiteParameterContactCustomCode' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.customcode');
        $siteParameter->setCategory(category: 'pages.contact');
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
        $siteParameter->setPosition(position: 3);
        $siteParameter->setType(type: '3');
        $siteParameter->setHelpText(helpText: 'for-analytical-scripts-only  script-desactivatable-by-user');
    };

    yield 'SiteParameterScriptAdvertising' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'ad-scripts-on-all-pages');
        $siteParameter->setCategory(category: 'settings.global');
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

    yield 'SiteParameterCommunicationFrom' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'global.site.communication_from');
        $siteParameter->setCategory(category: 'settings.global');
        $siteParameter->setPosition(position: 2);
        $siteParameter->setType(type: '0');
    };

    yield 'SiteParameterCookies' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'cookies-list');
        $siteParameter->setCategory(category: 'pages.cookies');
        $siteParameter->setValue(value: '<h3>Cookies internes nécessaires au site pour fonctionner </h3><table><thead><tr style="text-align:center;"><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Nom du cookie</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Finalité</strong></p></th><th table style="border:solid 1px black;" style="border:solid;" colspan="1" rowspan="1"><p><strong>Durée de conservation</strong></p></th></tr></thead><tbody><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>PHPSESSID</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilisé par Cap-collectif pour garantir la session de l’utilisateur</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Session</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>hasFullConsent</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilisé par Cap-collectif  pour sauvegarder les choix de consentement des cookies tiers.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr></tbody></table');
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
        $siteParameter->setValue(value: '<div style="vertical-align:baseline;white-space:pre;white-space:pre-wrap;"><h2 dir="ltr" style="line-height:1.2;margin-top:30pt;margin-bottom:15pt;"><b><span>Éditeur</span></b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span style="font-style:italic;vertical-align:baseline;white-space:pre;white-space:pre-wrap;">En attente</span></p><h2 dir="ltr" style="line-height:1.2;margin-top:30pt;margin-bottom:15pt;"><b>Directeur de la publication </b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span style="font-style:italic;vertical-align:baseline;white-space:pre;white-space:pre-wrap;">En attente</span></p><h2 dir="ltr" style="line-height:1.2;margin-top:30pt;margin-bottom:15pt;"><b>Conception et réalisation du site </b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><a href="https://cap-collectif.com/" style=""><span style="font-weight:700;vertical-align:baseline;white-space:pre;white-space:pre-wrap;">Cap Collectif</span></a><br /><span >2 Rue Neuve Saint-Pierre</span><br /><span >75004 Paris</span><br /><span >France</span></p><h2 dir="ltr" style="line-height:1.2;margin-top:30pt;margin-bottom:15pt;"><b>Hébergement</b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span >Assuré par </span><a href="https://www.ovh.com/fr/" style=""><span style="font-size:11pt;color:#1155cc;text-decoration:underline;-webkit-text-decoration-skip:none;text-decoration-skip-ink:none;vertical-align:baseline;white-space:pre;white-space:pre-wrap;">OVH</span></a><span > </span></p><p><span >SAS OVH,</span><br /><span >2 rue Kellermann</span><br /><span >59100 Roubaix</span><br /><span >France</span></p></div>');
        $siteParameter->setPosition(position: 5);
        $siteParameter->setType(type: '1');
    };

    yield 'SiteParameterHomePageShareButton' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'homepage.jumbotron.share_button');
        $siteParameter->setCategory(category: 'pages.homepage');
        $siteParameter->setValue(value: 0);
        $siteParameter->setIsEnabled(isEnabled: false);
        $siteParameter->setPosition(position: 120);
        $siteParameter->setType(type: '8');
    };

    yield 'SiteParameterContactTitle' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameter = new SiteParameter();

        yield $siteParameter;
        $siteParameter->setKeyname(keyname: 'contact.title');
        $siteParameter->setCategory(category: 'pages.contact');
        $siteParameter->setPosition(position: 0);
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
