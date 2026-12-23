<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'SiteParameterHomePageJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'Participez à l\'élaboration de la loi');
    };

    yield 'SiteParameterHomePageJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '<p> Parlement & Citoyens permet aux parlementaires et aux citoyens de travailler ensemble à la résolution de problèmes de société par la rédaction de propositions de loi.</p>');
    };

    yield 'SiteParameterHomePageJumbotronButtonFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Comment ça marche ?');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronButton', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterHomePageJumbotronButtonLinkFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '/pages/comment-ça-marche');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronButtonLink', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterFooterTextTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'À propos');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterFooterTextTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterFooterTextBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Ce site participatif a été réalisé grâce à la plateforme innovante de participation <a href="http://www.cap-collectif.com">Cap Collectif</a>, selon les principes de la <a href="http://fr.wikipedia.org/wiki/Gouvernement_ouvert">démocratie ouverte</a>.');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterFooterTextBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterProjectsJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Projets participatifs');
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterProjectsJumbotronTitle', class: TranslatableInterface::class));
    };

    yield 'SiteParameterProjectsJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Ce 21 janvier, le gouvernement a officiellement ouvert les contributions citoyennes au Grand débat national. Une plateforme permet à chacun de participer. A la manoeuvre, la jeune pousse Cap Collectif, qui a 5 ans cette année.');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterProjectsJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterProjectsContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Personne n’a jamais eu un projet aussi énorme”, lâche Cyril Lage, cofondateur de Cap Collectif, la civic tech en charge d’organiser le Grand débat national lancé par le gouvernement à la suite de la crise des “Gilets jaunes”. Objectif : faire participer les citoyens aux grandes questions de politiques publiques à travers 4 thématiques : transition écologique ; fiscalité et dépenses publiques ; démocratie et citoyenneté ; organisation de l’Etat et des services publics.');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterProjectsContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterThemesJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Thèmes');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterThemesJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterThemesJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'C’est à travers le site granddebat.fr créé par Cap Collectif que la Commission nationale du débat public (CNDP) a choisi de parler aux Français. “Si vous voulez faire participer tout le monde, la meilleure façon de le faire c’est par le numérique. Les gens n’ont pas le temps d’aller dans des réunions publiques, et pour nous, le coût est 200 fois moins cher qu’en présentiel”, analyse Cyril Lage.');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterThemesJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterThemesContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Le principe est simple : la startup met à disposition d’associations, d’institutions publiques et privées une plateforme de six applications participatives en mode SaaS (software as a service). Un logiciel développé depuis plusieurs années par la startup. Une valeur sûre pour le gouvernement, Cap Collectif n’en n’est pas à son coup d’essai et revendique plus de 750 projets menés et 130 clients.');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterThemesContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterContactJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Lancée en 2014, la jeune pousse a décollé un an après quand le gouvernement a fait appel à elle avec la loi pour une République numérique d’Axelle Lemaire, ex-secrétaire d’Etat chargée du Numérique. Au total, 21.000 contributeurs ont enrichi le texte initial. Les clients se sont ensuite enchaîné : la CFDT, EELV ou encore les Etats généraux de l’alimentation en 2017. Plus récemment, elle a été derrière la consultation des “Gilets jaunes” organisée à la Réunion.');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterContactContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Consultations citoyennes, appels à projets, pétitions, votations sont rendues possibles grâce aux modules mis à disposition des clients. Libre à eux ensuite de choisir ceux dont ils ont besoin. On peut voter, commenter, argumenter, lancer des débats… A l’issue, le logiciel analyse la diversité des propositions pour les faire remonter et offrir au client une vue d’ensemble.');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterContactContentAddressFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactContentAddress', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'Cap Collectif<br>2 Rue Neuve Saint-Pierre<br>75004 Paris<br>');
    };

    yield 'SiteParameterContactContentPhoneFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactContentPhone', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '01 86 95 95 59');
    };

    yield 'SiteParameterAdminNotificationReceiveAddressFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'dev@cap-collectif.com');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterAdminNotificationReceiveAddress', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterAdminMailContactFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'coucou@cap-collectif.com');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterAdminMailContact', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterSitenameFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Cap-Collectif');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterSitename', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterOrganizationNameFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Cap Collectif');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterOrganizationName', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterCommunicationFromFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'de Cap Collectif');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterCommunicationFrom', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterBlogJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterBlogJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'Description de la page "Blog"');
    };

    yield 'SiteParameterBlogJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Blog');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterBlogJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterBlogDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p>Bienvenue sur la page blog</p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterBlogDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterLoginTopFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p>Je suis un texte</p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterLoginTop', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterLoginBottomFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p>Et moi aussi</p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterLoginBottom', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterEventTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Évènements');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterEventTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterEventContentPageFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p>Bienvenue sur la page événements</p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterEventContentPage', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterMembersJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterMembersJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'Liste des inscrits');
    };

    yield 'SiteParameterShieldTextFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterShieldText', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '<p>Ce site est réservé aux inscrits</p>');
    };

    yield 'SiteParameterMetaDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterMetaDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'Participez à l\'élaboration de la loi');
    };

    yield 'SiteParameterCharterContentFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Retrouvez sur cette page la possibilité de pouvoir afficher la charte du site.      <h2>Charte</h2>      <p>Un text très long</p><p>Un texte un peu plus court</p><h3>En tant que membre de Cap-Collectif</h3><p>Un texte un peu plus court</p><p>Un texte moyen</p><h2>En conséquence, je m’engage :</h2><h3>En conséquence, je m’engage :</h3><p>Un texte un peu plus court</p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterCharterContent', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterCookiesFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<h3>Cookies internes nécessaires au site pour fonctionner </h3><table><thead><tr style="text-align:center;"><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Nom du cookie</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Finalité</strong></p></th><th table style="border:solid 1px black;" style="border:solid;" colspan="1" rowspan="1"><p><strong>Durée de conservation</strong></p></th></tr></thead><tbody><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>PHPSESSID</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilisé par Cap-collectif pour garantir la session de l’utilisateur</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Session</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>hasFullConsent</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilisé par Cap-collectif  pour sauvegarder les choix de consentement des cookies tiers.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr></tbody></table><h3>Cookies de mesure d\'audience</h3><p>Les outils de mesures d’audience sont déployés afin d’obtenir des informations sur la navigation des visiteurs. Ils permettent notamment de comprendre comment les utilisateurs arrivent sur un site et de reconstituer leur parcours.</p><p>URL du site utilise l\'outil de mesure d\'audience <a href="https://www.google.com/url?q=https://www.google.fr/analytics/terms/fr.html&sa=D&ust=1555580197522000">Google Analytics</a>.</p><table><thead><tr style="text-align:center;"><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Nom du cookie</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Finalité</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Durée de conservation</strong></p></th></tr></thead><tbody><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>_ga</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Enregistre un identifiant unique utilisé pour générer des données statistiques sur la façon dont le visiteur utilise le site.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>_gat</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Ce cookie est utilisé pour surveiller le taux de requêtes vers les serveurs de Google Analytics.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>10 mn</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>_gid</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Ce cookie stocke et met à jour une valeur unique pour chaque page visitée.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>24h</p></td></tr></tbody></table><h3>Cookies de communication personnalisée</h3><p>Les cookies de communication personnalisée sont utilisés pour effectuer le suivi des visiteurs et ainsi proposer les messages de communication de la plateforme sur les autres sites internet et/ou applications qu’ils consultent.</p><p>URL du site utilise l‘outil <a href="https://www.google.com/url?q=https://marketingplatform.google.com/intl/fr_ALL/about/&sa=D&ust=1555580197525000">Google Marketing Platform</a>.</p><table><thead><tr style="text-align:center;"><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Nom du cookie</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Finalité<strong></p> </th> <th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Durée de conservation</strong></p></th></tr></thead><tbody><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>IDE</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilisé par Google Marketing Platform pour enregistrer et signaler les actions de l\'utilisateur du site après qu\'il ait vu ou cliqué sur un message de communication de la plateforme afin de mesurer l\'efficacité et présenter des messages de communication adaptés à l\'utilisateur.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>DSID</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilisé par  Google Marketing Platform  afin de suivre votre activité multi-appareils.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr></tbody></table>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterCookies', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterPrivacyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p><div style="vertical-align:baseline; white-space:pre-wrap;"><p style="line-height:1.2; margin-top:0pt; margin-bottom:0pt; text-align:center;">Dernière mise à jour:<span style="background-color:yellow;">[Date de mise en ligne /de mise à jour]</span></p><p style="line-height:1.2; margin-top:0pt; margin-bottom:0pt; text-align:justify;"> </p><div style="margin-left:-6.8pt;"> <table style="border:none;border-collapse:collapse"><colgroup><col width="614" /></colgroup><tbody><tr style="height:95pt"> <td style="border:black solid 0.5pt;vertical-align:middle;padding:0pt 3.5pt 0pt 3.5pt;"><p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-align:justify;"><span style="font-weight:700;">Bienvenue sur </span><span style="background-color:yellow; font-weight:700;">URL</span>(ci-après la « <span style="font-weight:700;">Plateforme</span> »)<span style="font-weight:700;">.</span></p><p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-align:justify;"><span style="font-weight:700;">Le responsable de traitement de vos données personnelles est </span><span style="background-color:yellow; font-weight:700;">NOM DE LA PERSONNE MORALE</span> (ci-après « </span><span style="font-weight:700;">nous</span> »).</p><p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-indent:-3.05pt;text-align:justify;padding:0pt 0pt 0pt 3.05pt;">Adresse postale:</span><span style="background-color:yellow;">ADRESSE</span></p><p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-indent:-3.05pt;text-align:justify;padding:0pt 0pt 0pt 3.05pt;">Adresse mail:</span><span style="background-color:yellow;">ADRESSE</span></p><p style="line-height:1.2; margin-top:0pt; margin-bottom:0pt; text-align:right;"><a href="/legal">Voir les mentions légales</a></span></p> </td></tr></tbody> </table></div><div style="line-height:1.2;margin-top:0pt;margin-bottom:0pt;text-align:justify;"> <p>Dans le cadre de <span style="background-color:yellow;">NOM DU SITE</span>, vous nous transmettez des informations en vous inscrivant, en participant à des projets participatifs et en communiquant avec nous. Les champs obligatoires sont indiqués comme tels dans les formulaires. Nous nous engageons à ce que la collecte et le traitement de vos données soient effectués de manière licite, loyale et transparente, conformément au <a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees" style="text-decoration-line:none;"><span style="">Règlement européen général sur la protection des données</span></a> (« RGPD ») et à la<a href="https://www.cnil.fr/fr/loi-78-17-du-6-janvier-1978-modifiee" style="text-decoration-line:none;"><span style="">Loi informatiques et Libertés de 1978 modifiée</span></a> (« LIL »). </p> <p>Cette collecte d&acute;information se limite au nécessaire, conformément au principe de minimisation des données. Les définitions fournies à <a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre1#Article4" style="text-decoration-line:none;"><span style="">l&acute;article 4 du RGPD</span></a> sont applicables aux présentes. En cas de mise à jour, nous n&acute;abaisserons pas le niveau de confidentialité de manière substantielle sans l&acute;information préalable des personnes concernées. </p> <p>Par la présente, nous nous efforcerons de répondre en toute transparence aux questions suivantes:Quelles catégories de données personnelles traitons-nous ? Dans quels buts ? Sur quelles bases légales ? Quels sont vos droits ? Comment les exercer ? Pendant combien de temps les données sont-elles conservées ? Vous trouverez également nos engagements en matière de sous-traitance, de transferts, de communication à des tiers et en cas de faille de sécurité. </p> <p>Pour toute précision ou réclamation, n&acute;hésitez pas à nous contacter. </p> <p><span style="font-weight:700;">Avertissements.</span> <span style="font-weight:700;">Si vous décidez de publier des données relevant de votre vie privée ou sensibles</span> (opinion politiques et philosophiques, appartenance syndicale, information sur votre santé, orientation sexuelle, convictions religieuses…) à votre initiative ou déduites <span style="font-style:italic;">via</span> vos votes, contributions, arguments, commentaires et prises de position de quelque nature que ce soit sur la Plateforme rattachée à votre profil, vous devez être vigilants car celle-ci seront visibles. Nous vous rappelons que les traitements portant sur des données à caractère personnel rendues publiques par la personne concernée ne sont pas soumis à l&acute;interdiction de principe au traitement de données sensibles par la loi (Art. 8, II, 4° de la loi Informatiques et Libertés de 1978). </p> <p><span style="font-weight:700;">QUELLES DONNÉES PERSONNELLES COLLECTONS-NOUS SUR LA PLATEFORME ? </span></p> <p><span style="font-weight:700;">Données d&acute;inscription et informations requises pour participer.</span> Pour vous inscrire, nous vous demandons de fournir un nom ou un pseudonyme, une adresse électronique, et de créer un mot de passe. <span style="background-color:yellow;">Vous pourrez également nous indiquer votre statut (liste des types) et votre code postal, à titre facultatif</span>. Pour vous inscrire, il vous sera enfin demandé de cocher que vous n&acute;êtes pas un robot (technologie reCaptcha). </p> <p><span style="font-weight:700;">Données du profil public. </span>Votre nom / pseudonyme choisi au moment de l&acute;inscription sera visible sur la Plateforme et sur la page de présentation de votre profil, que vous pouvez enrichir. Pour éditer et personnaliser votre profil, et uniquement si vous le souhaitez, vous pouvez ajouter une photo de profil, une biographie, votre localisation, votre site web et les liens vers vos profils sur les réseaux sociaux. </p> <p><span style="font-weight:700;">Contributions.</span> Vous pouvez participer à la vie de la Plateforme en publiant des contributions. Ces contributions permettent de connaître la position des personnes inscrites sur la Plateforme. Leur contenu, date et heure sont rendus publiques – sauf mention contraire – et sont rattachés à votre profil. </p> <p><span style="font-weight:700;">Journaux de connexion. </span>Des données d&acute;utilisation (adresses IP, logs de connexion et d&acute;utilisation) sont collectées automatiquement sur la Plateforme. </p> <p><span style="font-weight:700;">Cookies.</span> Voir notre <a href="/cookies-page">Politique des cookies</a>.</p> <p><span style="font-weight:700;">DANS QUELS BUTS CES DONNEES SONT-ELLES COLLECTEES ? </span></p> <p><span style="font-weight:700;">Les données personnelles collectées ont pour finalité la gestion de la participation et l&acute;analyse quantitative et qualitative des contributions dans le cadre de </span><span style="background-color:yellow; font-weight:700;">NOM DU SITE</span><span style="font-weight:700;">. </span></p> <p>Les données d&acute;inscription confiées nous permettent d&acute;assurer la gestion de votre compte sur la Plateforme, des procédures d&acute;authentification, de mot de passe oublié, mais aussi de traiter vos éventuelles demandes. </p> <p>Votre adresse électronique devra notamment être confirmée pour finaliser l&acute;inscription et ne sera pas rendue publique. Si vous en formulez le souhait, nous vous adresserons également notre newsletter. </p> <p>L&acute;outil Captcha protège la Plateforme contre l&acute;inscription en masse de façon automatisé. </p> <p><span style="font-weight:700;">PENDANT COMBIEN DE TEMPS VOS DONNEES SONT-ELLES CONSERVEES ? </span></p> <p>Les données identifiantes sont conservées pendant toute la durée de l&acute;inscription à la Plateforme et jusqu&acute;à ce que vous supprimiez votre compte ou que la Plateforme ne soit plus en ligne. </p> <p>Nous avons également des obligations de conservation des données de connexion conformément au <a href="https://www.legifrance.gouv.fr/affichTexte.do?cidTexte=JORFTEXT000023646013&amp;dateTexte=20190111" style="text-decoration-line:none;"><span style="">décret n° 2011-219 du 25 février 2011 relatif à la conservation et à la communication des données permettant d&acute;identifier toute personne ayant contribué à la création d&acute;un contenu mis en ligne.</span></a> </p> <p><span style="font-weight:700;">Attention, il ne sera plus possible de modifier vos contributions à l&acute;issue de la phase de participation.</span> Si vous supprimez votre compte, vos contributions apparaîtront sous le pseudonyme « <span style="font-style:italic;">utilisateur supprimé ».</span> A l&acute;issue des phases de consultations, si la Plateforme est toujours en ligne, vous avez ainsi la possibilité de supprimer les données identifiantes à tout moment. </p> <p>Votre email pourra être conservé pour vous proposer toute information sur <span style="background-color:yellow;">NOM DU SITE</span> pendant <span style="background-color:yellow;">3 mois</span> à compter de la fermeture de la Plateforme. Un lien de désinscription vous sera proposé dans toute communication. </p> <p>Au-delà de ces durées, vous êtes informé que les données personnelles que nous collectons pourront être anonymisées et conservées à des fins statistiques. Sinon, elles feront l&acute;objet d&acute;une suppression définitive. Nous pouvons publier, divulguer et utiliser les informations agrégées (informations combinées de telle sorte que personne ne puisse plus être identifié ou mentionné) et les informations non personnelles à des fins d&acute;analyse de la participation sur la Plateforme et pour justifier des décisions que nous pourrions prendre à l&acute;issue des phases de participation à un projet donné. </p> <p>Si vous souhaitez conserver la trace de l&acute;ensemble des informations et contributions que vous avez publié sur la Plateforme, vous pouvez demander une copie téléchargeable de ces dernières sous forme de tableau, dans l&acute;onglet « Données » des paramètres, en cliquant sur « Export ». </p> <p><span style="font-weight:700;">QUELS SONT VOS DROITS ? COMMENT LES EXERCER ?</span></p> <p><span style="font-weight:700;">La Plateforme est conçue pour vous permettre de gérer directement vos données personnelles. </span></p> <p>Après vous êtes inscrit sur la Plateforme, <span style="font-weight:700;">vous pouvez déréférencer votre profil public des résultats des moteurs de recherche</span> depuis les paramètres de votre compte (case à cocher dans l&acute;onglet « profil » des paramètres du compte). </p> <p><span style="font-weight:700;">Si vous ne souhaitez pas être identifiable</span> nous vous recommandons de participer sous un pseudonyme, de ne pas afficher votre visage en photo de profil, ni de fournir des liens vers vos comptes personnels sur les réseaux sociaux ou tout élément qui permettrait de vous identifier directement ou indirectement. Enfin, nous vous rappelons que vos codes d&acute;accès à cette plateforme sont personnels, uniques, confidentiels, incessibles et intransmissibles. Ils ne sauraient être partagés, cédés, revendus, ou retransmis. </p> <p>Dans les limites prévues par la loi, vous pouvez accéder et obtenir copie des données vous concernant, vous opposer au traitement de ces données, les faire rectifier ou les faire effacer. Un lien de désinscription vous sera proposé dans toute communication n&acute;ayant pas un caractère purement administratif. Vous disposez également d&acute;un droit à la limitation du traitement de vos données. </p> <p>Les demandes d&acute;exercice de vos droits peuvent être adressées au responsable de traitement par voie postale (<span style="background-color:yellow;">INDIQUER L&acute;ADRESSE</span>) ou par voie électronique à <span style="background-color:yellow;">INDIQUER EMAIL</span>. </p> <p>Notre délégué à la protection des données personnelles est joignable par email à <span style="background-color:yellow;">INDIQUER EMAIL</span> ou par voie postale (<span style="background-color:yellow;">INDIQUER L&acute;ADRESSE</span>). </p> <p>Si vous estimez après nous avoir contacté que les droits sur vos données n&acute;ont pas été respectés, vous pouvez introduire une réclamation auprès de la CNIL. </p> <p><a href="https://www.cnil.fr/fr/les-droits-pour-maitriser-vos-donnees-personnelles" style="text-decoration-line:none;"><span style="">Voir le site de la CNIL pour plus d&acute;informations sur vos droits.</span></a> </p> <p><span style="font-weight:700;">NOS ENGAGEMENTS EN MATIERE DE SOUS-TRAITANCE, COMMUNICATION ET TRANSFERTS DE DONNEES</span></p> <p><span style="font-weight:700;">Vos données nominatives sont à usage interne, elles sont strictement confidentielles et ne peuvent être divulguées à des tiers, sauf en cas d&acute;accord exprès ou si vous avez décidé de les rendre publiques. </span></p> <p>En cas de communication de vos données personnelles à un tiers, quelle que soit sa qualité, nous nous assurerons préalablement que ce dernier est tenu d&acute;appliquer des conditions de confidentialité identiques aux nôtres. </p> <p>Nous nous engageons à (i) ce que tout sous-traitant, dont Cap Collectif propulsant la Plateforme présente des garanties contractuelles suffisantes et appropriées pour respecter vos droits, afin que le traitement réponde aux exigences du RGPD et (ii) à respecter les <a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre5" style="text-decoration-line:none;"><span style="">dispositions</span></a> du RGPD applicables aux transferts des données. </p> <p>Sur la base de nos obligations légales, vos données personnelles pourront être divulguées en application d&acute;une loi, d&acute;un règlement ou en vertu d&acute;une décision d&acute;une autorité réglementaire ou judiciaire compétente. </p> <p><span style="background-color:yellow;">Dans une logique d&acute;ouverture en ligne des informations détenues par les acteurs publics et privés, vos contributions publiques pourront, </span><span style="background-color:yellow; font-weight:700;text-decoration-line:underline; text-decoration-skip-ink:none; vertical-align:baseline; white-space:pre-wrap;">après anonymisation</span><span style="background-color:yellow;">, être consultées via l&acute;API (URL) et/ou la page « données publiques » (URL).</span></p> <p><span style="font-weight:700;">INDICATIONS EN CAS DE VIOLATION DE DONNÉES</span></p> <p>Nous nous engageons à mettre en œuvre toutes les mesures techniques et organisationnelles appropriées grâce à des moyens de sécurisation physiques et logistiques permettant de garantir un niveau de sécurité adapté au regard des risques d&acute;accès accidentels, non autorisés ou illégaux, de divulgation, d&acute;altération, de perte ou encore de destruction des données personnelles vous concernant.</span> </p> <p>Dans l&acute;éventualité où nous prendrions connaissance d&acute;un accès illégal aux données personnelles vous concernant, stockées sur nos serveurs ou ceux de nos prestataires, ou d&acute;un accès non autorisé ayant pour conséquence la réalisation des risques identifiés ci-dessus, nous nous engageons à :</span><br /> </p> <ul style="list-style-type:disc; vertical-align:baseline; white-space:pre; margin-left:-10.9pt; line-height:1.2; margin-top:0pt; margin-bottom:0pt; text-align:justify;"><li>Vous notifier l&acute;incident dans les plus brefs délais si cela est susceptible d&acute;engendrer un risque élevé pour vos droits et libertés ;</li><li>Examiner les causes de l&acute;incident ;</li><li>Prendre les mesures nécessaires dans la limite du raisonnable afin d&acute;amoindrir les effets négatifs et préjudices pouvant résulter dudit incident.</li> </ul> <p>En aucun cas les engagements définis au point ci-dessus ne peuvent être assimilés à une quelconque reconnaissance de faute ou de responsabilité quant à la survenance de l&acute;incident en question.</p></div></div></p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterPrivacy', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterLegalFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterLegal', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '&lt;div style=&quot;vertical-align:baseline;white-space:pre;white-space:pre-wrap;&quot;&gt;&lt;h2 dir=&quot;ltr&quot; style=&quot;line-height:1.2;margin-top:30pt;margin-bottom:15pt;&quot;&gt;&lt;b&gt;&lt;span&gt;&Eacute;diteur&lt;/span&gt;&lt;/b&gt;&lt;/h2&gt;&lt;p dir=&quot;ltr&quot; style=&quot;line-height:1.38;margin-top:0pt;margin-bottom:10pt;&quot;&gt;&lt;span style=&quot;vertical-align:baseline;white-space:pre;white-space:pre-wrap;&quot;&gt;En attente&lt;/span&gt;&lt;/p&gt;&lt;h2 dir=&quot;ltr&quot; style=&quot;line-height:1.2;margin-top:30pt;margin-bottom:15pt;&quot;&gt;&lt;b&gt;Directeur de la publication &lt;/b&gt;&lt;/h2&gt;&lt;p dir=&quot;ltr&quot; style=&quot;line-height:1.38;margin-top:0pt;margin-bottom:10pt;&quot;&gt;&lt;span style=&quot;vertical-align:baseline;white-space:pre;white-space:pre-wrap;&quot;&gt;En attente&lt;/span&gt;&lt;/p&gt;&lt;h2 dir=&quot;ltr&quot; style=&quot;line-height:1.2;margin-top:30pt;margin-bottom:15pt;&quot;&gt;&lt;b&gt;Conception et r&eacute;alisation du site &lt;/b&gt;&lt;/h2&gt;&lt;p dir=&quot;ltr&quot; style=&quot;line-height:1.38;margin-top:0pt;margin-bottom:10pt;&quot;&gt;&lt;a href=&quot;https://cap-collectif.com/&quot; style=&quot;text-decoration:none;&quot;&gt;&lt;span style=&quot;font-weight:700;text-decoration:none;vertical-align:baseline;white-space:pre;white-space:pre-wrap;&quot;&gt;Cap Collectif&lt;/span&gt;&lt;/a&gt;&lt;br /&gt;&lt;span &gt;2 Rue Neuve Saint-Pierre&lt;/span&gt;&lt;br /&gt;&lt;span &gt;75004 Paris&lt;/span&gt;&lt;br /&gt;&lt;span &gt;France&lt;/span&gt;&lt;/p&gt;&lt;h2 dir=&quot;ltr&quot; style=&quot;line-height:1.2;margin-top:30pt;margin-bottom:15pt;&quot;&gt;&lt;b&gt;H&eacute;bergement&lt;/b&gt;&lt;/h2&gt;&lt;p dir=&quot;ltr&quot; style=&quot;line-height:1.38;margin-top:0pt;margin-bottom:10pt;&quot;&gt;&lt;span &gt;Assur&eacute; par &lt;/span&gt;&lt;a href=&quot;https://www.ovh.com/fr/&quot; style=&quot;text-decoration:none;&quot;&gt;&lt;span style=&quot;color:#1155cc;background-color:transparent;text-decoration:underline;-webkit-text-decoration-skip:none;text-decoration-skip-ink:none;vertical-align:baseline;white-space:pre;white-space:pre-wrap;&quot;&gt;OVH&lt;/span&gt;&lt;/a&gt;&lt;span &gt; &lt;/span&gt;&lt;/p&gt;&lt;p&gt;&lt;span &gt;SAS OVH,&lt;/span&gt;&lt;br /&gt;&lt;span &gt;2 rue Kellermann&lt;/span&gt;&lt;br /&gt;&lt;span &gt;59100 Roubaix&lt;/span&gt;&lt;br /&gt;&lt;span &gt;France&lt;/span&gt;&lt;/p&gt;&lt;/div&gt;');
    };

    yield 'SiteParameterContactTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setValue(value: 'Contact');
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };
})();
