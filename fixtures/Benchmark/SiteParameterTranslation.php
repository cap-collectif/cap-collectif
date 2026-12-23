<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'SiteParameterHomePageJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Projet participatif');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterHomePageJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'sd');
    };

    yield 'SiteParameterHomePageJumbotronButtonFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Participer');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronButton', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterHomePageJumbotronButtonLinkFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '/projects');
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
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterProjectsJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterProjectsJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Retrouvez ici les différents projets');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterProjectsJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterProjectsContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterProjectsContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'sd');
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
        $siteParameterTranslation->setValue(value: '<p><text(100)></p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterThemesJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterThemesContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p><text(100)></p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterThemesContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterContactJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'sd');
    };

    yield 'SiteParameterContactContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p>Une remarque, un avis à partager, ou une demande d’informations supplémentaires ? Nous vous invitons à compléter le formulaire ci-dessous. Nous nous engageons à vous répondre dans les meilleurs délais.</p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterContactContentAddressFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p>Cap Collectif<br>25, rue Claude Tillier<br>75012 Paris.</p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactContentAddress', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterContactContentPhoneFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactContentPhone', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterSitenameFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Projet participatif');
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

    yield 'SiteParameterBlogJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Retrouvez ici les derniers articles');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterBlogJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterBlogJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Actualités');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterBlogJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterBlogDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterBlogDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterLoginTopFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterLoginTop', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'Bienvenue la plateforme des devs.');
    };

    yield 'SiteParameterLoginBottomFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterLoginBottom', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'Les comptes disponibles sont dans `fixtures/Dev/User.yml`.');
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
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterEventContentPage', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterMembersJumbotronBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterMembersJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterMembersJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Liste des inscrits');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterMembersJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterMembersContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterMembersContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterEmailSenderNameFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Cap Collectif');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterEmailSenderName', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterEmailAddressFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'assistance@cap-collectif.com');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterEmailAddress', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterShieldTextFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterShieldText', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterMetaDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterMetaDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterEventMetaDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterEventMetaDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterBlogMetaDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterBlogMetaDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterThemesMetaDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterThemesMetaDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterProjectsMetaDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterProjectsMetaDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterMembersMetaDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterMembersMetaDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterContactMetaDescriptionFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactMetaDescription', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterCharterContentFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p>Toute personne peut s’exprimer librement sur la plateforme sous réserve de respecter la présente charte.</p> <p>En m’inscrivant sur la plateforme:<ul><li>J’adhère à la démarche de participation:je cherche à améliorer les idées, projets, propositions formulées, en donnant mon avis, et propose moi-même de nouvelles solutions ;</li><li>J’atteste de ma pleine et entière adhésion aux valeurs et aux règles du débat démocratique.</li></ul></p><p>En conséquence, je m’engage en tant que participant:<ul><li>À ne publier aucune information volontairement erronée, tronquée, ou hors sujet ;</li><li>À reconnaître à chacun le droit d’avoir une opinion différente de la mienne et à la respecter ;</li><li>À n’exprimer, diffuser, ou partager aucun contenu offensant ou contraire à la loi ;</li><li>À signaler aux modérateurs tous les contenus en infraction avec la présente Charte.</li></ul></p><p>Les contributions dont le comportement est contraire à cette Charte sont susceptibles d’être modérées ou supprimées sans préavis. L’équipe de modération se réserve donc le droit de supprimer:<ul><li>Les messages à vocation publicitaire, promotionnelle ou commerciale ;</li><li>Les contributions prosélytes (politique, sectaire, religieuse, sexuelle, etc.) - sont considérées comme prosélytes les contributions qui invitent à un acte de mobilisation (signer une pétition, participer à une manifestation, etc.) ou qui ont pour vocation de susciter l\'adhésion ;</li><li>Les contributions portant atteinte à autrui, c\'est-à-dire attaquant une personne ou un groupe de personnes en raison de leurs caractéristiques propres ;</li><li>Les contributions dont le propos est injurieux, grossier, diffamatoire, irrespectueux, agressif, violent, raciste,xénophobe,homophobe, ou faisant l’apologie des crimes de guerre ;</li><li>Les contributions renvoyant des sites internet ou des contenus dont la teneur ne respecterait pas la présente charte.</li></ul></p><p>Chaque personne peut contribuer tant qu’elle s’engage à respecter au préalable les règles de la Charte. En cas de violation grave ou répétée de la Charte, l’utilisateur est passible de voir son compte suspendu ou supprimé. </p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterCharterContent', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterCookiesFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: html_entity_decode(string: '<h3>Cookies internes n&eacute;cessaires au site pour fonctionner </h3><table><thead><tr style="text-align:center;"><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Nom du cookie</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Finalit&eacute;</strong></p></th><th table style="border:solid 1px black;" style="border:solid;" colspan="1" rowspan="1"><p><strong>Dur&eacute;e de conservation</strong></p></th></tr></thead><tbody><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>PHPSESSID</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilis&eacute; par Cap-collectif pour garantir la session de l&rsquo;utilisateur</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Session</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>hasFullConsent</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilis&eacute; par Cap-collectif &nbsp;pour sauvegarder les choix de consentement des cookies tiers.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr></tbody></table><h3>Cookies de mesure d&#39;audience</h3><p>Les outils de mesures d&rsquo;audience sont d&eacute;ploy&eacute;s afin d&rsquo;obtenir des informations sur la navigation des visiteurs. Ils permettent notamment de comprendre comment les utilisateurs arrivent sur un site et de reconstituer leur parcours.</p><p>URL du site utilise l&#39;outil de mesure d&#39;audience <a href="https://www.google.com/url?q=https://www.google.fr/analytics/terms/fr.html&amp;sa=D&amp;ust=1555580197522000">Google Analytics</a>.</p><table><thead><tr style="text-align:center;"><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Nom du cookie</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Finalit&eacute;</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Dur&eacute;e de conservation</strong></p></th></tr></thead><tbody><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>_ga</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Enregistre un identifiant unique utilis&eacute; pour g&eacute;n&eacute;rer des donn&eacute;es statistiques sur la fa&ccedil;on dont le visiteur utilise le site.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>_gat</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Ce cookie est utilis&eacute; pour surveiller le taux de requ&ecirc;tes vers les serveurs de Google Analytics.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>10 mn</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>_gid</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Ce cookie stocke et met &agrave; jour une valeur unique pour chaque page visit&eacute;e.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>24h</p></td></tr></tbody></table><h3>Cookies de communication personnalis&eacute;e</h3><p>Les cookies de communication personnalis&eacute;e sont utilis&eacute;s pour effectuer le suivi des visiteurs et ainsi proposer les messages de communication du grand d&eacute;bat &nbsp;sur les autres sites internet et/ou applications qu&rsquo;ils consultent.</p><p>URL du site&nbsp;utilise l&lsquo;outil <a href="https://www.google.com/url?q=https://marketingplatform.google.com/intl/fr_ALL/about/&amp;sa=D&amp;ust=1555580197525000">Google Marketing Platform</a>.</p><table><thead><tr style="text-align:center;"><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Nom du cookie</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Finalit&eacute;<strong></p> </th> <th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Dur&eacute;e de conservation</strong></p></th></tr></thead><tbody><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>IDE</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilis&eacute; par Google Marketing Platform pour enregistrer et signaler les actions de l&#39;utilisateur du site apr&egrave;s qu&#39;il ait vu ou cliqu&eacute; sur un message de communication du grand d&eacute;bat afin de mesurer l&#39;efficacit&eacute; et pr&eacute;senter des messages de communication adapt&eacute;s &agrave; l&#39;utilisateur.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>DSID</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilis&eacute; par &nbsp;Google Marketing Platform &nbsp;afin de suivre votre activit&eacute; multi-appareils.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr></tbody></table>'));
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterCookies', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterPrivacyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: html_entity_decode(string: '<p>&lt;div style="font-size:11pt; font-family:Arial; color:black; background-color:transparent; font-variant-numeric:normal; font-variant-east-asian:normal; vertical-align:baseline; white-space:pre-wrap;"&gt;&lt;p style="line-height:1.2; margin-top:0pt; margin-bottom:0pt; text-align:center;"&gt;Dernière mise à jour:&lt;span style="background-color:yellow;"&gt;[Date de mise en ligne /de mise à jour]&lt;/span&gt;&lt;/p&gt;&lt;p style="line-height:1.2; margin-top:0pt; margin-bottom:0pt; text-align:justify;"&gt; &lt;/p&gt;&lt;div style="margin-left:-6.8pt;"&gt; &lt;table style="border:none;border-collapse:collapse"&gt;&lt;colgroup&gt;&lt;col width="614" /&gt;&lt;/colgroup&gt;&lt;tbody&gt;&lt;tr style="height:95pt"&gt; &lt;td style="border:black solid 0.5pt;vertical-align:middle;padding:0pt 3.5pt 0pt 3.5pt;"&gt;&lt;p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-align:justify;"&gt;&lt;span style="font-weight:700;"&gt;Bienvenue sur &lt;/span&gt;&lt;span style="background-color:yellow; font-weight:700;"&gt;URL&lt;/span&gt;(ci-après la « &lt;span style="font-weight:700;"&gt;Plateforme&lt;/span&gt; »)&lt;span style="font-weight:700;"&gt;.&lt;/span&gt;&lt;/p&gt;&lt;p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-align:justify;"&gt;&lt;span style="font-weight:700;"&gt;Le responsable de traitement de vos données personnelles est &lt;/span&gt;&lt;span style="background-color:yellow; font-weight:700;"&gt;NOM DE LA PERSONNE MORALE&lt;/span&gt; (ci-après « &lt;/span&gt;&lt;span style="font-weight:700;"&gt;nous&lt;/span&gt; »).&lt;/p&gt;&lt;p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-indent:-3.05pt;text-align:justify;padding:0pt 0pt 0pt 3.05pt;"&gt;Adresse postale:&lt;/span&gt;&lt;span style="background-color:yellow;"&gt;ADRESSE&lt;/span&gt;&lt;/p&gt;&lt;p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-indent:-3.05pt;text-align:justify;padding:0pt 0pt 0pt 3.05pt;"&gt;Adresse mail:&lt;/span&gt;&lt;span style="background-color:yellow;"&gt;ADRESSE&lt;/span&gt;&lt;/p&gt;&lt;p style="line-height:1.2; margin-top:0pt; margin-bottom:0pt; text-align:right;"&gt;&lt;a href="/legal"&gt;Voir les mentions légales&lt;/a&gt;&lt;/span&gt;&lt;/p&gt; &lt;/td&gt;&lt;/tr&gt;&lt;/tbody&gt; &lt;/table&gt;&lt;/div&gt;&lt;div style="line-height:1.2;margin-top:0pt;margin-bottom:0pt;text-align:justify;"&gt; &lt;p&gt;Dans le cadre de &lt;span style="background-color:yellow;"&gt;NOM DU SITE&lt;/span&gt;, vous nous transmettez des informations en vous inscrivant, en participant à des projets participatifs et en communiquant avec nous. Les champs obligatoires sont indiqués comme tels dans les formulaires. Nous nous engageons à ce que la collecte et le traitement de vos données soient effectués de manière licite, loyale et transparente, conformément au &lt;a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees" style="text-decoration-line:none;"&gt;&lt;span style="font-size:11pt; font-family:Arial;  "&gt;Règlement européen général sur la protection des données&lt;/span&gt;&lt;/a&gt; (« RGPD ») et à la&lt;a href="https://www.cnil.fr/fr/loi-78-17-du-6-janvier-1978-modifiee" style="text-decoration-line:none;"&gt;&lt;span style="font-size:11pt; font-family:Arial;  "&gt;Loi informatiques et Libertés de 1978 modifiée&lt;/span&gt;&lt;/a&gt; (« LIL »). &lt;/p&gt; &lt;p&gt;Cette collecte d&amp;acute;information se limite au nécessaire, conformément au principe de minimisation des données. Les définitions fournies à &lt;a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre1#Article4" style="text-decoration-line:none;"&gt;&lt;span style="font-size:11pt; font-family:Arial;  "&gt;l&amp;acute;article 4 du RGPD&lt;/span&gt;&lt;/a&gt; sont applicables aux présentes. En cas de mise à jour, nous n&amp;acute;abaisserons pas le niveau de confidentialité de manière substantielle sans l&amp;acute;information préalable des personnes concernées. &lt;/p&gt; &lt;p&gt;Par la présente, nous nous efforcerons de répondre en toute transparence aux questions suivantes:Quelles catégories de données personnelles traitons-nous ? Dans quels buts ? Sur quelles bases légales ? Quels sont vos droits ? Comment les exercer ? Pendant combien de temps les données sont-elles conservées ? Vous trouverez également nos engagements en matière de sous-traitance, de transferts, de communication à des tiers et en cas de faille de sécurité. &lt;/p&gt; &lt;p&gt;Pour toute précision ou réclamation, n&amp;acute;hésitez pas à nous contacter. &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Avertissements.&lt;/span&gt; &lt;span style="font-weight:700;"&gt;Si vous décidez de publier des données relevant de votre vie privée ou sensibles&lt;/span&gt; (opinion politiques et philosophiques, appartenance syndicale, information sur votre santé, orientation sexuelle, convictions religieuses…) à votre initiative ou déduites &lt;span style="font-style:italic;"&gt;via&lt;/span&gt; vos votes, contributions, arguments, commentaires et prises de position de quelque nature que ce soit sur la Plateforme rattachée à votre profil, vous devez être vigilants car celle-ci seront visibles. Nous vous rappelons que les traitements portant sur des données à caractère personnel rendues publiques par la personne concernée ne sont pas soumis à l&amp;acute;interdiction de principe au traitement de données sensibles par la loi (Art. 8, II, 4° de la loi Informatiques et Libertés de 1978). &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;QUELLES DONNÉES PERSONNELLES COLLECTONS-NOUS SUR LA PLATEFORME ? &lt;/span&gt;&lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Données d&amp;acute;inscription et informations requises pour participer.&lt;/span&gt; Pour vous inscrire, nous vous demandons de fournir un nom ou un pseudonyme, une adresse électronique, et de créer un mot de passe. &lt;span style="background-color:yellow;"&gt;Vous pourrez également nous indiquer votre statut (liste des types) et votre code postal, à titre facultatif&lt;/span&gt;. Pour vous inscrire, il vous sera enfin demandé de cocher que vous n&amp;acute;êtes pas un robot (technologie reCaptcha). &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Données du profil public. &lt;/span&gt;Votre nom / pseudonyme choisi au moment de l&amp;acute;inscription sera visible sur la Plateforme et sur la page de présentation de votre profil, que vous pouvez enrichir. Pour éditer et personnaliser votre profil, et uniquement si vous le souhaitez, vous pouvez ajouter une photo de profil, une biographie, votre localisation, votre site web et les liens vers vos profils sur les réseaux sociaux. &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Contributions.&lt;/span&gt; Vous pouvez participer à la vie de la Plateforme en publiant des contributions. Ces contributions permettent de connaître la position des personnes inscrites sur la Plateforme. Leur contenu, date et heure sont rendus publiques – sauf mention contraire – et sont rattachés à votre profil. &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Journaux de connexion. &lt;/span&gt;Des données d&amp;acute;utilisation (adresses IP, logs de connexion et d&amp;acute;utilisation) sont collectées automatiquement sur la Plateforme. &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Cookies.&lt;/span&gt; Voir notre &lt;a href="/cookies-page"&gt;Politique des cookies&lt;/a&gt;.&lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;DANS QUELS BUTS CES DONNEES SONT-ELLES COLLECTEES ? &lt;/span&gt;&lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Les données personnelles collectées ont pour finalité la gestion de la participation et l&amp;acute;analyse quantitative et qualitative des contributions dans le cadre de &lt;/span&gt;&lt;span style="background-color:yellow; font-weight:700;"&gt;NOM DU SITE&lt;/span&gt;&lt;span style="font-weight:700;"&gt;. &lt;/span&gt;&lt;/p&gt; &lt;p&gt;Les données d&amp;acute;inscription confiées nous permettent d&amp;acute;assurer la gestion de votre compte sur la Plateforme, des procédures d&amp;acute;authentification, de mot de passe oublié, mais aussi de traiter vos éventuelles demandes. &lt;/p&gt; &lt;p&gt;Votre adresse électronique devra notamment être confirmée pour finaliser l&amp;acute;inscription et ne sera pas rendue publique. Si vous en formulez le souhait, nous vous adresserons également notre newsletter. &lt;/p&gt; &lt;p&gt;L&amp;acute;outil Captcha protège la Plateforme contre l&amp;acute;inscription en masse de façon automatisé. &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;PENDANT COMBIEN DE TEMPS VOS DONNEES SONT-ELLES CONSERVEES ? &lt;/span&gt;&lt;/p&gt; &lt;p&gt;Les données identifiantes sont conservées pendant toute la durée de l&amp;acute;inscription à la Plateforme et jusqu&amp;acute;à ce que vous supprimiez votre compte ou que la Plateforme ne soit plus en ligne. &lt;/p&gt; &lt;p&gt;Nous avons également des obligations de conservation des données de connexion conformément au &lt;a href="https://www.legifrance.gouv.fr/affichTexte.do?cidTexte=JORFTEXT000023646013&amp;amp;dateTexte=20190111" style="text-decoration-line:none;"&gt;&lt;span style="font-size:11pt; font-family:Arial;  "&gt;décret n° 2011-219 du 25 février 2011 relatif à la conservation et à la communication des données permettant d&amp;acute;identifier toute personne ayant contribué à la création d&amp;acute;un contenu mis en ligne.&lt;/span&gt;&lt;/a&gt; &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Attention, il ne sera plus possible de modifier vos contributions à l&amp;acute;issue de la phase de participation.&lt;/span&gt; Si vous supprimez votre compte, vos contributions apparaîtront sous le pseudonyme « &lt;span style="font-style:italic;"&gt;utilisateur supprimé ».&lt;/span&gt; A l&amp;acute;issue des phases de consultations, si la Plateforme est toujours en ligne, vous avez ainsi la possibilité de supprimer les données identifiantes à tout moment. &lt;/p&gt; &lt;p&gt;Votre email pourra être conservé pour vous proposer toute information sur &lt;span style="background-color:yellow;"&gt;NOM DU SITE&lt;/span&gt; pendant &lt;span style="background-color:yellow;"&gt;3 mois&lt;/span&gt; à compter de la fermeture de la Plateforme. Un lien de désinscription vous sera proposé dans toute communication. &lt;/p&gt; &lt;p&gt;Au-delà de ces durées, vous êtes informé que les données personnelles que nous collectons pourront être anonymisées et conservées à des fins statistiques. Sinon, elles feront l&amp;acute;objet d&amp;acute;une suppression définitive. Nous pouvons publier, divulguer et utiliser les informations agrégées (informations combinées de telle sorte que personne ne puisse plus être identifié ou mentionné) et les informations non personnelles à des fins d&amp;acute;analyse de la participation sur la Plateforme et pour justifier des décisions que nous pourrions prendre à l&amp;acute;issue des phases de participation à un projet donné. &lt;/p&gt; &lt;p&gt;Si vous souhaitez conserver la trace de l&amp;acute;ensemble des informations et contributions que vous avez publié sur la Plateforme, vous pouvez demander une copie téléchargeable de ces dernières sous forme de tableau, dans l&amp;acute;onglet « Données » des paramètres, en cliquant sur « Export ». &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;QUELS SONT VOS DROITS ? COMMENT LES EXERCER ?&lt;/span&gt;&lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;La Plateforme est conçue pour vous permettre de gérer directement vos données personnelles. &lt;/span&gt;&lt;/p&gt; &lt;p&gt;Après vous êtes inscrit sur la Plateforme, &lt;span style="font-weight:700;"&gt;vous pouvez déréférencer votre profil public des résultats des moteurs de recherche&lt;/span&gt; depuis les paramètres de votre compte (case à cocher dans l&amp;acute;onglet « profil » des paramètres du compte). &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Si vous ne souhaitez pas être identifiable&lt;/span&gt; nous vous recommandons de participer sous un pseudonyme, de ne pas afficher votre visage en photo de profil, ni de fournir des liens vers vos comptes personnels sur les réseaux sociaux ou tout élément qui permettrait de vous identifier directement ou indirectement. Enfin, nous vous rappelons que vos codes d&amp;acute;accès à cette plateforme sont personnels, uniques, confidentiels, incessibles et intransmissibles. Ils ne sauraient être partagés, cédés, revendus, ou retransmis. &lt;/p&gt; &lt;p&gt;Dans les limites prévues par la loi, vous pouvez accéder et obtenir copie des données vous concernant, vous opposer au traitement de ces données, les faire rectifier ou les faire effacer. Un lien de désinscription vous sera proposé dans toute communication n&amp;acute;ayant pas un caractère purement administratif. Vous disposez également d&amp;acute;un droit à la limitation du traitement de vos données. &lt;/p&gt; &lt;p&gt;Les demandes d&amp;acute;exercice de vos droits peuvent être adressées au responsable de traitement par voie postale (&lt;span style="background-color:yellow;"&gt;INDIQUER L&amp;acute;ADRESSE&lt;/span&gt;) ou par voie électronique à &lt;span style="background-color:yellow;"&gt;INDIQUER EMAIL&lt;/span&gt;. &lt;/p&gt; &lt;p&gt;Notre délégué à la protection des données personnelles est joignable par email à &lt;span style="background-color:yellow;"&gt;INDIQUER EMAIL&lt;/span&gt; ou par voie postale (&lt;span style="background-color:yellow;"&gt;INDIQUER L&amp;acute;ADRESSE&lt;/span&gt;). &lt;/p&gt; &lt;p&gt;Si vous estimez après nous avoir contacté que les droits sur vos données n&amp;acute;ont pas été respectés, vous pouvez introduire une réclamation auprès de la CNIL. &lt;/p&gt; &lt;p&gt;&lt;a href="https://www.cnil.fr/fr/les-droits-pour-maitriser-vos-donnees-personnelles" style="text-decoration-line:none;"&gt;&lt;span style="font-size:11pt; font-family:Arial;  "&gt;Voir le site de la CNIL pour plus d&amp;acute;informations sur vos droits.&lt;/span&gt;&lt;/a&gt; &lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;NOS ENGAGEMENTS EN MATIERE DE SOUS-TRAITANCE, COMMUNICATION ET TRANSFERTS DE DONNEES&lt;/span&gt;&lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;Vos données nominatives sont à usage interne, elles sont strictement confidentielles et ne peuvent être divulguées à des tiers, sauf en cas d&amp;acute;accord exprès ou si vous avez décidé de les rendre publiques. &lt;/span&gt;&lt;/p&gt; &lt;p&gt;En cas de communication de vos données personnelles à un tiers, quelle que soit sa qualité, nous nous assurerons préalablement que ce dernier est tenu d&amp;acute;appliquer des conditions de confidentialité identiques aux nôtres. &lt;/p&gt; &lt;p&gt;Nous nous engageons à (i) ce que tout sous-traitant, dont Cap Collectif propulsant la Plateforme présente des garanties contractuelles suffisantes et appropriées pour respecter vos droits, afin que le traitement réponde aux exigences du RGPD et (ii) à respecter les &lt;a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre5" style="text-decoration-line:none;"&gt;&lt;span style="font-size:11pt; font-family:Arial;  "&gt;dispositions&lt;/span&gt;&lt;/a&gt; du RGPD applicables aux transferts des données. &lt;/p&gt; &lt;p&gt;Sur la base de nos obligations légales, vos données personnelles pourront être divulguées en application d&amp;acute;une loi, d&amp;acute;un règlement ou en vertu d&amp;acute;une décision d&amp;acute;une autorité réglementaire ou judiciaire compétente. &lt;/p&gt; &lt;p&gt;&lt;span style="background-color:yellow;"&gt;Dans une logique d&amp;acute;ouverture en ligne des informations détenues par les acteurs publics et privés, vos contributions publiques pourront, &lt;/span&gt;&lt;span style="background-color:yellow; font-weight:700;text-decoration-line:underline; text-decoration-skip-ink:none; vertical-align:baseline; white-space:pre-wrap;"&gt;après anonymisation&lt;/span&gt;&lt;span style="background-color:yellow;"&gt;, être consultées via l&amp;acute;API (URL) et/ou la page « données publiques » (URL).&lt;/span&gt;&lt;/p&gt; &lt;p&gt;&lt;span style="font-weight:700;"&gt;INDICATIONS EN CAS DE VIOLATION DE DONNÉES&lt;/span&gt;&lt;/p&gt; &lt;p&gt;Nous nous engageons à mettre en œuvre toutes les mesures techniques et organisationnelles appropriées grâce à des moyens de sécurisation physiques et logistiques permettant de garantir un niveau de sécurité adapté au regard des risques d&amp;acute;accès accidentels, non autorisés ou illégaux, de divulgation, d&amp;acute;altération, de perte ou encore de destruction des données personnelles vous concernant.&lt;/span&gt; &lt;/p&gt; &lt;p&gt;Dans l&amp;acute;éventualité où nous prendrions connaissance d&amp;acute;un accès illégal aux données personnelles vous concernant, stockées sur nos serveurs ou ceux de nos prestataires, ou d&amp;acute;un accès non autorisé ayant pour conséquence la réalisation des risques identifiés ci-dessus, nous nous engageons à :&lt;/span&gt;&lt;br /&gt; &lt;/p&gt; &lt;ul style="list-style-type:disc; font-size:11pt; font-family:Calibri, sans-serif; color:black; vertical-align:baseline; white-space:pre; margin-left:-10.9pt; line-height:1.2; margin-top:0pt; margin-bottom:0pt; text-align:justify;"&gt;&lt;li&gt;Vous notifier l&amp;acute;incident dans les plus brefs délais si cela est susceptible d&amp;acute;engendrer un risque élevé pour vos droits et libertés ;&lt;/li&gt;&lt;li&gt;Examiner les causes de l&amp;acute;incident ;&lt;/li&gt;&lt;li&gt;Prendre les mesures nécessaires dans la limite du raisonnable afin d&amp;acute;amoindrir les effets négatifs et préjudices pouvant résulter dudit incident.&lt;/li&gt; &lt;/ul&gt; &lt;p&gt;En aucun cas les engagements définis au point ci-dessus ne peuvent être assimilés à une quelconque reconnaissance de faute ou de responsabilité quant à la survenance de l&amp;acute;incident en question.&lt;/p&gt;&lt;/div&gt;&lt;/div&gt;</p>'));
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterPrivacy', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterLegalFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterLegal', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: htmlentities(string: '<div style="font-size:11pt;font-family:&acute;Open Sans&acute;,sans-serif;color:#000000;background-color:transparent;font-weight:400;font-style:normal;font-variant:normal;text-decoration:none;vertical-align:baseline;white-space:pre;white-space:pre-wrap;"><h2 dir="ltr" style="line-height:1.2;margin-top:30pt;margin-bottom:15pt;"><b><span>Éditeur</span></b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span style="font-size:11pt;font-family:&acute;Open Sans&acute;,sans-serif;color:#000000;background-color:transparent;font-weight:400;font-style:italic;font-variant:normal;text-decoration:none;vertical-align:baseline;white-space:pre;white-space:pre-wrap;">En attente</span></p><h2 dir="ltr" style="line-height:1.2;margin-top:30pt;margin-bottom:15pt;"><b>Directeur de la publication </b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span style="font-size:11pt;font-family:&acute;Open Sans&acute;,sans-serif;color:#000000;background-color:transparent;font-weight:400;font-style:italic;font-variant:normal;text-decoration:none;vertical-align:baseline;white-space:pre;white-space:pre-wrap;">En attente</span></p><h2 dir="ltr" style="line-height:1.2;margin-top:30pt;margin-bottom:15pt;"><b>Conception et réalisation du site </b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><a href="https://cap-collectif.com/" style="text-decoration:none;"><span style="font-size:11pt;font-family:&acute;Open Sans&acute;,sans-serif;color:#000000;background-color:transparent;font-weight:700;font-style:normal;font-variant:normal;text-decoration:none;vertical-align:baseline;white-space:pre;white-space:pre-wrap;">Cap Collectif</span></a><br /><span >25 rue Claude Tillier</span><br /><span >75012 Paris</span><br /><span >France</span></p><h2 dir="ltr" style="line-height:1.2;margin-top:30pt;margin-bottom:15pt;"><b>Hébergement</b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span >Assuré par </span><a href="https://www.ovh.com/fr/" style="text-decoration:none;"><span style="font-size:11pt;font-family:&acute;Open Sans&acute;,sans-serif;color:#1155cc;background-color:transparent;font-weight:400;font-style:normal;font-variant:normal;text-decoration:underline;-webkit-text-decoration-skip:none;text-decoration-skip-ink:none;vertical-align:baseline;white-space:pre;white-space:pre-wrap;">OVH</span></a><span > </span></p><p><span >SAS OVH,</span><br /><span >2 rue Kellermann</span><br /><span >59100 Roubaix</span><br /><span >France</span></p></div>'));
    };

    yield 'SiteParameterContactTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Contact');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };
})();
