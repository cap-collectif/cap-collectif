<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Section\SectionTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'SectionIntroFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionIntro', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Introduction');
        $sectionTranslation->setTeaser(teaser: 'Teaser de l\'intro');
        $sectionTranslation->setBody(body: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
    };

    yield 'SectionVideosFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionVideos', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Vidéos');
        $sectionTranslation->setTeaser(teaser: 'Plein de vidéos par ici');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionProjectsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionProjects', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Projets participatifs');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionThemesFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionThemes', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Thèmes');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionNewsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionNews', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Actualités');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionEventsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionEvents', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Évènements');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionNewsletterFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionNewsletter', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Lettre d\'information');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionSocialNetworksFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionSocialNetworks', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Restez à l\'écoute');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionMetricsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionMetrics', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Chiffres-clés');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionCustomEnabledFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionCustomEnabled', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Section activée');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: 'Un super long contenu');
    };

    yield 'SectionCustomDisabledFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionCustomDisabled', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Section désactivée');
        $sectionTranslation->setTeaser(teaser: 'Maître corbeau, sur un arbre perché, | Tenait en son bec un fromage.');
        $sectionTranslation->setBody(body: 'Un super long contenu');
    };

    yield 'SectionProposalsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionProposals', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Mise en avant d\'une étape de collecte');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionQuestionFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionQuestion', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Mise en avant d\'une étape de collecte de questions');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionIntroEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionIntro', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Introduction');
        $sectionTranslation->setTeaser(teaser: 'Intro teaser');
        $sectionTranslation->setBody(body: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
    };

    yield 'SectionVideosEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionVideos', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Videos');
        $sectionTranslation->setTeaser(teaser: 'Lot of cool videos here');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionProjectsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionProjects', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Participative projects');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionThemesEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionThemes', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Themes');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionNewsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionNews', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'News');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionEventsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionEvents', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Events');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionNewsletterEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionNewsletter', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Newsletter');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionSocialNetworksEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionSocialNetworks', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Social networks');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionMetricsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionMetrics', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Metrics');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionCustomEnabledEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionCustomEnabled', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Custom enabled');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: 'A very not so long content');
    };

    yield 'SectionCustomDisabledEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionCustomDisabled', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Custom disabled');
        $sectionTranslation->setTeaser(teaser: 'Mister corbeau, in an arbre perché, | Tenait en his bec a fromage.');
        $sectionTranslation->setBody(body: 'A very not so long content');
    };

    yield 'SectionProposalsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionProposals', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Collect step highlight');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionQuestionEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionQuestion', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Collect step questions highlight');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionProjectsMapFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionProjectsMap', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Carte des projets participatifs');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionProjectsMapEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionProjectsMap', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Participatory projects map');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionCarrouselFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionCarrousel', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'En-tête défilante');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionCarrouselEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionCarrousel', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Carrousel');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionCarrouselHighlightedFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionCarrouselHighlighted', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'A la une');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionCarrouselHighlightedEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionCarrouselHighlighted', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Highlighted');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };
})();
