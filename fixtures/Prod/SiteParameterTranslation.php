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
        $siteParameterTranslation->setValue(value: '&lt;p&gt;' . $fixtures->faker->text(100) . '&lt;p&gt;');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterThemesJumbotronBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterThemesContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '&lt;p&gt;' . $fixtures->faker->text(100) . '&lt;p&gt;');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterThemesContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterContactContentBodyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p><span>Une remarque, un avis à partager, ou une demande d’informations supplémentaires ? Nous vous invitons à compléter le formulaire ci-dessous. Nous nous engageons à vous répondre dans les meilleurs délais.</span><br><span>Si vous avez une question technique, n’hésitez pas à consulter notre<span> </span></span><a href="https://aide-utilisateurs.helpscoutdocs.com/" rel="nofollow">centre d’aide</a><span>, vous y trouverez sûrement une réponse.</span></p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactContentBody', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterContactContentAddressFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p>Cap Collectif<br>2 Rue Neuve Saint-Pierre<br>75004 Paris.</p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactContentAddress', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterHomePageJumbotronBody7FR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'la charte');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronBody7', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterHomePageJumbotronBody8FR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '/pages/charte');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterHomePageJumbotronBody8', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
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

    yield 'SiteParameterEventTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Évènements');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterEventTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterMembersJumbotronTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Liste des inscrits');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterMembersJumbotronTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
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

    yield 'SiteParameterCharterContentFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:9pt;"><span style="vertical-align:baseline;">Toute personne peut s’exprimer librement sur la plateforme sous réserve de respecter la présente charte.</span></p>    <p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:9pt;"><span style="font-weight:700;vertical-align:baseline;">En m’inscrivant sur la plateforme :</span></p>    <ul style="margin-top:0;margin-bottom:0;padding-inline-start:48px;"><li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">J’adhère à la démarche de participation :je cherche à améliorer les idées, projets, propositions formulées, en donnant mon avis et propose moi-même de nouvelles solutions;</span></li>    <li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">J’atteste de ma pleine et entière adhésion aux valeurs et aux règles du débat démocratique.</span></li>    </ul>        <p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:9pt;"><span style="font-weight:700;vertical-align:baseline;">En conséquence, je m\'engage en tant que participant :</span></p>        <ul style="margin-top:0;margin-bottom:0;padding-inline-start:48px;"><li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">À ne publier aucune information volontairement erronée, tronquée, ou hors sujet;</span></li><li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">À reconnaître à chacun le droit d\'avoir une opinion différente de la mienne et à la respecter;</span></li>    <li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">À n\'exprimer, diffuser, ou partager aucun contenu offensant ou contraire à la loi;</span></li>    <li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">À signaler aux modérateurs tous les contenus en infraction avec la présente Charte.</span></li>    </ul>    <p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:9pt;"><span style="font-weight:700;vertical-align:baseline;">Les contributions dont le comportement est contraire à cette Charte sont susceptibles d\'être modérées ou supprimées sans préavis. L\'équipe de modération se réserve donc le droit de supprimer :</span></p>    <ul style="margin-top:0;margin-bottom:0;padding-inline-start:48px;">    <li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">Les messages à vocation publicitaire, promotionnelle ou commerciale;</span></li>    <li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">Les contributions prosélytes (politique, sectaire, religieuse, sexuelle, etc.) - sont considérées comme prosélytes les contributions qui invitent à un acte de mobilisation (signer une pétition, participer à une manifestation, etc.) ou qui ont pour vocation de susciter l\'adhésion;</span></li>    <li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">Les contributions portant atteinte à autrui, c\'est-à-dire attaquant une personne ou un groupe de personnes en raison de leurs caractéristiques propres;</span></li>    <li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">Les contributions dont le propos est injurieux, grossier, diffamatoire, irrespectueux, agressif, violent, raciste, xénophobe, homophobe ou faisant l\'apologie des crimes de guerre;</span></li>    <li aria-level="1" dir="ltr" style="list-style-type:disc;vertical-align:baseline;"><span style="vertical-align:baseline;">Les contributions renvoyant des sites internet ou des contenus dont la teneur ne respecterait pas la présente charte.</span><br />  &nbsp;</li>    </ul>        <p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:0pt;"><span style="vertical-align:baseline;">Chaque personne peut contribuer tant qu\'elle s\'engage à respecter au préalable les règles de la Charte. En cas de violation grave ou répétée de la Charte, l\'utilisateur est passible de voir son compte suspendu ou supprimé.</span></p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterCharterContent', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterCookiesFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<h3>Cookies internes nécessaires au site pour fonctionner </h3><table><thead><tr style="text-align:center;"><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Nom du cookie</strong></p></th><th table style="border:solid 1px black;" colspan="1" rowspan="1"><p><strong>Finalité</strong></p></th><th table style="border:solid 1px black;" style="border:solid;" colspan="1" rowspan="1"><p><strong>Durée de conservation</strong></p></th></tr></thead><tbody><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>PHPSESSID</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilisé par Cap-collectif pour garantir la session de l’utilisateur</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Session</p></td></tr><tr><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>hasFullConsent</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>Utilisé par Cap-collectif  pour sauvegarder les choix de consentement des cookies tiers.</p></td><td table style="border:solid 1px black;" colspan="1" rowspan="1"><p>13 mois</p></td></tr></tbody></table>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterCookies', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterPrivacyFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: '<p><div style="font-variant-numeric:normal; font-variant-east-asian:normal; vertical-align:baseline; white-space:pre-wrap;"><p style="margin-top:0pt; margin-bottom:0pt; text-align:center;">Dernière mise à jour:<span style="background-color:yellow;">[Date de mise en ligne /de mise à jour]</span></p><p style="margin-top:0pt; margin-bottom:0pt; text-align:justify;"> </p><div > <table style="border:none;border-collapse:collapse"><colgroup><col width="614" /></colgroup><tbody><tr style="height:95pt"> <td style="border:black solid 0.5pt;vertical-align:middle;padding:0pt 3.5pt 0pt 3.5pt;"><p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-align:justify;"><span style="font-weight:700;">Bienvenue sur </span><span style="background-color:yellow; font-weight:700;">URL</span>(ci-après la « <span style="font-weight:700;">Plateforme</span> »)<span style="font-weight:700;">.</span></p><p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-align:justify;"><span style="font-weight:700;">Le responsable de traitement de vos données personnelles est </span><span style="background-color:yellow; font-weight:700;">NOM DE LA PERSONNE MORALE</span> (ci-après « </span><span style="font-weight:700;">nous</span> »).</p><p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-indent:-3.05pt;text-align:justify;padding:0pt 0pt 0pt 3.05pt;">Adresse postale:</span><span style="background-color:yellow;">ADRESSE</span></p><p style="line-height:1.28;margin-top:0pt;margin-bottom:0pt;text-indent:-3.05pt;text-align:justify;padding:0pt 0pt 0pt 3.05pt;">Adresse mail:</span><span style="background-color:yellow;">ADRESSE</span></p><p style="margin-top:0pt; margin-bottom:0pt; text-align:right;"><a href="/legal">Voir les mentions légales</a></span></p> </td></tr></tbody> </table></div><div style="margin-top:0pt;margin-bottom:0pt;text-align:justify;"> <p>Dans le cadre de <span style="background-color:yellow;">NOM DU SITE</span>, vous nous transmettez des informations en vous inscrivant, en participant à des projets participatifs et en communiquant avec nous. Les champs obligatoires sont indiqués comme tels dans les formulaires. Nous nous engageons à ce que la collecte et le traitement de vos données soient effectués de manière licite, loyale et transparente, conformément au <a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees" style="text-decoration-line:none;"><span style=" ">Règlement européen général sur la protection des données</span></a> (« RGPD ») et à la<a href="https://www.cnil.fr/fr/loi-78-17-du-6-janvier-1978-modifiee" style="text-decoration-line:none;"><span style=" ">Loi informatiques et Libertés de 1978 modifiée</span></a> (« LIL »). </p> <p>Cette collecte d&apos;information se limite au nécessaire, conformément au principe de minimisation des données. Les définitions fournies à <a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre1#Article4" style="text-decoration-line:none;"><span style=" ">l&apos;article 4 du RGPD</span></a> sont applicables aux présentes. En cas de mise à jour, nous n&apos;abaisserons pas le niveau de confidentialité de manière substantielle sans l&apos;information préalable des personnes concernées. </p> <p>Par la présente, nous nous efforcerons de répondre en toute transparence aux questions suivantes:Quelles catégories de données personnelles traitons-nous ? Dans quels buts ? Sur quelles bases légales ? Quels sont vos droits ? Comment les exercer ? Pendant combien de temps les données sont-elles conservées ? Vous trouverez également nos engagements en matière de sous-traitance, de transferts, de communication à des tiers et en cas de faille de sécurité. </p> <p>Pour toute précision ou réclamation, n&apos;hésitez pas à nous contacter. </p> <p><span style="font-weight:700;">Avertissements.</span> <span style="font-weight:700;">Si vous décidez de publier des données relevant de votre vie privée ou sensibles</span> (opinion politiques et philosophiques, appartenance syndicale, information sur votre santé, orientation sexuelle, convictions religieuses…) à votre initiative ou déduites <span style="font-style:italic;">via</span> vos votes, contributions, arguments, commentaires et prises de position de quelque nature que ce soit sur la Plateforme rattachée à votre profil, vous devez être vigilants car celle-ci seront visibles. Nous vous rappelons que les traitements portant sur des données à caractère personnel rendues publiques par la personne concernée ne sont pas soumis à l&apos;interdiction de principe au traitement de données sensibles par la loi (Art. 8, II, 4° de la loi Informatiques et Libertés de 1978). </p> <p><span style="font-weight:700;">QUELLES DONNÉES PERSONNELLES COLLECTONS-NOUS SUR LA PLATEFORME ? </span></p> <p><span style="font-weight:700;">Données d&apos;inscription et informations requises pour participer.</span> Pour vous inscrire, nous vous demandons de fournir un nom ou un pseudonyme, une adresse électronique, et de créer un mot de passe. Pour vous inscrire, nous vous demandons de fournir un nom ou un pseudonyme, une adresse électronique, et de créer un mot de passe. Il vous sera enfin demandé de confirmer que vous n’êtes pas un robot (technologie reCaptcha).</p> <p><span style="font-weight:700;">Données du profil public. </span>Votre nom / pseudonyme choisi au moment de l&apos;inscription sera visible sur la Plateforme et sur la page de présentation de votre profil, que vous pouvez enrichir. Pour éditer et personnaliser votre profil, et uniquement si vous le souhaitez, vous pouvez ajouter une photo de profil, une biographie, votre localisation, votre site web et les liens vers vos profils sur les réseaux sociaux. </p> <p><span style="font-weight:700;">Contributions.</span> Vous pouvez participer à la vie de la Plateforme en publiant des contributions. Ces contributions permettent de connaître l`opinion des personnes inscrites sur la Plateforme. Leur contenu, date et heure sont rendus publiques – sauf mention contraire – et sont rattachés à votre profil. </p> <p><span style="font-weight:700;">Journaux de connexion. </span>Des données d&apos;utilisation (adresses IP, logs de connexion et d&apos;utilisation) sont collectées automatiquement sur la Plateforme. </p> <p><span style="font-weight:700;">Cookies.</span> Voir notre <a href="/cookies-page">Politique des cookies</a>.</p> <p><span style="font-weight:700;">DANS QUELS BUTS CES DONNEES SONT-ELLES COLLECTEES ? </span></p> <p><span style="font-weight:700;">Les données personnelles collectées ont pour finalité la gestion de la participation et l&apos;analyse quantitative et qualitative des contributions dans le cadre de </span><span style="background-color:yellow; font-weight:700;">NOM DU SITE</span><span style="font-weight:700;">. </span></p> <p>Les données d&apos;inscription confiées nous permettent d&apos;assurer la gestion de votre compte sur la Plateforme, des procédures d&apos;authentification, de mot de passe oublié, mais aussi de traiter vos éventuelles demandes. </p> <p>Votre adresse électronique devra notamment être confirmée pour finaliser l&apos;inscription et ne sera pas rendue publique. Vous pouvez également choisir de recevoir notre newsletter sur les résultats de votre participation ou le lancement d’autres consultations à venir. </p> <p>L&apos;outil Captcha protège la Plateforme contre l&apos;inscription en masse de façon automatisé. </p> <p><span style="font-weight:700;">PENDANT COMBIEN DE TEMPS VOS DONNEES SONT-ELLES CONSERVEES ? </span></p> <p>Les données identifiantes sont conservées pendant toute la durée de l&apos;inscription à la Plateforme et jusqu&apos;à ce que vous supprimiez votre compte ou que la Plateforme ne soit plus en ligne. </p> <p>Nous avons également des obligations de conservation des données de connexion conformément au <a href="https://www.legifrance.gouv.fr/affichTexte.do?cidTexte=JORFTEXT000023646013&amp;dateTexte=20190111" style="text-decoration-line:none;"><span style=" ">décret n° 2011-219 du 25 février 2011 relatif à la conservation et à la communication des données permettant d&apos;identifier toute personne ayant contribué à la création d&apos;un contenu mis en ligne.</span></a> </p> <p><span style="font-weight:700;">Attention, il ne sera plus possible de modifier vos contributions à l&apos;issue de la phase de participation.</span> Si vous supprimez votre compte, vos contributions apparaîtront sous le pseudonyme « <span style="font-style:italic;">utilisateur supprimé ».</span> À l&apos;issue des phases de consultations, si la Plateforme est toujours en ligne, vous avez toujours la possibilité de supprimer les données identifiantes à tout moment. </p> <p>Votre email pourra être conservé pour vous proposer toute information sur <span style="background-color:yellow;">NOM DU SITE</span> pendant <span style="background-color:yellow;">3 mois</span> à compter de la fermeture de la Plateforme. Un lien de désinscription vous sera proposé dans toute communication. </p> <p>Au-delà de ces durées, vous êtes informé que les données personnelles que nous collectons pourront être anonymisées et conservées à des fins statistiques. Sinon, elles feront l&apos;objet d&apos;une suppression définitive. Nous pouvons publier, divulguer et utiliser les informations agrégées (informations combinées de telle sorte que personne ne puisse plus être identifié ou mentionné) et les informations non personnelles à des fins d&apos;analyse de la participation sur la Plateforme et pour justifier des décisions que nous pourrions prendre à l&apos;issue des phases de participation à un projet donné. </p> <p>Si vous souhaitez conserver la trace de l&apos;ensemble des informations et contributions que vous avez publié sur la Plateforme, vous pouvez demander une copie téléchargeable de ces dernières sous forme de tableau, dans l&apos;onglet « Données » des paramètres, en cliquant sur « Export ». </p> <p><span style="font-weight:700;">QUELS SONT VOS DROITS ? COMMENT LES EXERCER ?</span></p> <p><span style="font-weight:700;">La Plateforme est conçue pour vous permettre de gérer directement vos données personnelles. </span></p> <p>Par défaut, <span style="font-weight:700;">votre profil public n’est pas référencé par les moteurs de recherche.</span> Si vous souhaitez modifier cette configuration, vous pouvez le faire depuis les paramètres de votre compte (case à cocher dans l&apos;onglet « profil » des paramètres du compte). </p> <p><span style="font-weight:700;">Si vous ne souhaitez pas être identifiable</span> nous vous recommandons de participer sous un pseudonyme, de ne pas afficher votre visage en photo de profil, ni de fournir des liens vers vos comptes personnels sur les réseaux sociaux ou tout élément qui permettrait de vous identifier directement ou indirectement. Enfin, nous vous rappelons que vos codes d&apos;accès à cette plateforme sont personnels, uniques, confidentiels, incessibles et intransmissibles. Ils ne sauraient être partagés, cédés, revendus, ou retransmis. </p> <p>Dans les limites prévues par la loi, vous pouvez accéder et obtenir copie des données vous concernant, vous opposer au traitement de ces données, les faire rectifier ou les faire effacer. Un lien de désinscription vous sera proposé dans toute communication n&apos;ayant pas un caractère purement administratif. Vous disposez également d&apos;un droit à la limitation du traitement de vos données. </p> <p>Les demandes d&apos;exercice de vos droits peuvent être adressées au responsable de traitement par voie postale (<span style="background-color:yellow;">INDIQUER L&apos;ADRESSE</span>) ou par voie électronique à <span style="background-color:yellow;">INDIQUER EMAIL</span>. </p> <p>Notre délégué à la protection des données personnelles est joignable par voie postale <span style="background-color:yellow;">INDIQUER L’ADRESSE</span> ou par voie électronique (<span style="background-color:yellow;">INDIQUER EMAIL</span>). </p> <p>Si vous estimez après nous avoir contacté que les droits sur vos données n&apos;ont pas été respectés, vous pouvez introduire une réclamation auprès de la CNIL. </p> <p><a href="https://www.cnil.fr/fr/les-droits-pour-maitriser-vos-donnees-personnelles" style="text-decoration-line:none;"><span >Voir le site de la CNIL pour plus d&apos;informations sur vos droits.</span></a> </p> <p><span style="font-weight:700;">NOS ENGAGEMENTS EN MATIERE DE SOUS-TRAITANCE, COMMUNICATION ET TRANSFERTS DE DONNEES</span></p> <p><span style="font-weight:700;">Vos données nominatives sont à usage interne, elles sont strictement confidentielles et ne peuvent être divulguées à des tiers, sauf en cas d&apos;accord exprès ou si vous avez décidé de les rendre publiques. </span></p> <p>En cas de communication de vos données personnelles à un tiers, quelle que soit sa qualité, nous nous assurerons préalablement que ce dernier est tenu d&apos;appliquer des conditions de confidentialité identiques aux nôtres. </p> <p>Nous nous engageons à (i) ce que tout sous-traitant, dont Cap Collectif propulsant la Plateforme présente des garanties contractuelles suffisantes et appropriées pour respecter vos droits, afin que le traitement réponde aux exigences du RGPD et (ii) à respecter les <a href="https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre5" style="text-decoration-line:none;"><span style=" ">dispositions</span></a> du RGPD applicables aux transferts des données. </p> <p>Sur la base de nos obligations légales, vos données personnelles pourront être divulguées en application d&apos;une loi, d&apos;un règlement ou en vertu d&apos;une décision d&apos;une autorité réglementaire ou judiciaire compétente. </p> <p><span style="background-color:yellow;">Dans une logique d&apos;ouverture en ligne des informations détenues par les acteurs publics et privés, vos contributions publiques pourront, </span><span style="background-color:yellow; font-weight:700;text-decoration-line:underline; text-decoration-skip-ink:none; vertical-align:baseline; white-space:pre-wrap;">après anonymisation</span><span style="background-color:yellow;">, être consultées par via l’API.</span></p> <p><span style="font-weight:700;">INDICATIONS EN CAS DE VIOLATION DE DONNÉES</span></p> <p>Nous nous engageons à mettre en œuvre toutes les mesures techniques et organisationnelles appropriées grâce à des moyens de sécurisation physiques et logistiques permettant de garantir un niveau de sécurité adapté au regard des risques d&apos;accès accidentels, non autorisés ou illégaux, de divulgation, d&apos;altération, de perte ou encore de destruction des données personnelles vous concernant.</span> </p> <p>Dans l&apos;éventualité où nous prendrions connaissance d&apos;un accès illégal aux données personnelles vous concernant, stockées sur nos serveurs ou ceux de nos prestataires, ou d&apos;un accès non autorisé ayant pour conséquence la réalisation des risques identifiés ci-dessus, nous nous engageons à :</span><br /> </p><ul style="list-style-type:disc; vertical-align:baseline;  margin-left:-10.9pt; margin-top:0pt; margin-bottom:0pt; text-align:justify;"><li>Vous notifier l&apos;incident dans les plus brefs délais si cela est susceptible d&apos;engendrer un risque élevé pour vos droits et libertés; </li><li>Examiner les causes de l&apos;incident; </li><li>Prendre les mesures nécessaires dans la limite du raisonnable afin d&apos;amoindrir les effets négatifs et préjudices pouvant résulter dudit incident.</li> </ul><p>En aucun cas les engagements définis au point ci-dessus ne peuvent être assimilés à une quelconque reconnaissance de faute ou de responsabilité quant à la survenance de l&apos;incident en question.</p></div></div></p>');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterPrivacy', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterLegalFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterLegal', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '<div style="vertical-align:baseline;"><h2 dir="ltr" style="margin-top:30pt;margin-bottom:15pt;"><b><span>Éditeur</span></b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span style="font-style:italic;vertical-align:baseline;">En attente</span></p><h2 dir="ltr" style="margin-top:30pt;margin-bottom:15pt;"><b>Directeur de la publication </b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span style="color:#000000;font-weight:400;font-style:italic;vertical-align:baseline;">En attente</span></p><h2 dir="ltr" style="margin-top:30pt;margin-bottom:15pt;"><b>Conception et réalisation du site </b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><a href="https://cap-collectif.com/" style=""><span style="color:#000000;font-weight:700;vertical-align:baseline;">Cap Collectif</span></a><br /><span >2 Rue Neuve Saint-Pierre</span><br /><span >75004 Paris</span><br /><span >France</span></p><h2 dir="ltr" style="margin-top:30pt;margin-bottom:15pt;"><b>Hébergement</b></h2><p dir="ltr" style="line-height:1.38;margin-top:0pt;margin-bottom:10pt;"><span >Assuré par </span><a href="https://www.ovh.com/fr/" style=""><span style="color:#1155cc;font-weight:400;text-decoration:underline;-webkit-text-decoration-skip:none;text-decoration-skip-ink:none;vertical-align:baseline;">OVH</span></a><span > </span></p><p><span >SAS OVH,</span><br /><span >2 rue Kellermann</span><br /><span >59100 Roubaix</span><br /><span >France</span></p></div>');
    };

    yield 'SiteParameterContactTitleFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setValue(value: 'Contact');
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterContactTitle', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
    };

    yield 'SiteParameterShieldTextFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterShieldText', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: '');
    };

    yield 'SiteParameterCommunicationFromFR' => static function (PlatformFixtures $fixtures): Generator {
        $siteParameterTranslation = new SiteParameterTranslation();

        yield $siteParameterTranslation;
        $siteParameterTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SiteParameterCommunicationFrom', class: TranslatableInterface::class));
        $siteParameterTranslation->setLocale(locale: 'fr-FR');
        $siteParameterTranslation->setValue(value: 'des projets menés sur cette plateforme');
    };
})();
