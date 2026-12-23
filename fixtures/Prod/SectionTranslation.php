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
        $sectionTranslation->setTitle(title: 'La démarche');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: '<p>Introduisez ici votre démarche et vos objectifs.</p>');
    };

    yield 'SectionVideosFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionVideos', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Vidéos');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionProjectsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionProjects', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Projets participatifs');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionThemesFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionThemes', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Thèmes');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionNewsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionNews', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Actualités');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionEventsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionEvents', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Évènements');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionNewsletterFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionNewsletter', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Lettre d\'information');
        $sectionTranslation->setTeaser(teaser: 'Inscrivez-vous à la lettre d\'information pour rester informé de l\'actualité.');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionSocialNetworksFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionSocialNetworks', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Restez à l\'écoute');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionMetricsFr' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'fr-FR');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionMetrics', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Chiffres-clés');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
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

    yield 'SectionIntroEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionIntro', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Introduction');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: '<p>Insert your objectives here.</p>');
    };

    yield 'SectionVideosEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionVideos', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Videos');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionProjectsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionProjects', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Participative projects');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionThemesEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionThemes', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Themes');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionNewsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionNews', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'News');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionEventsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionEvents', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Events');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionNewsletterEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionNewsletter', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Newsletter');
        $sectionTranslation->setTeaser(teaser: 'Sign up to the newsletter to stay tuned');
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionSocialNetworksEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionSocialNetworks', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Social networks');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
    };

    yield 'SectionMetricsEn' => static function (PlatformFixtures $fixtures): Generator {
        $sectionTranslation = new SectionTranslation();

        yield $sectionTranslation;
        $sectionTranslation->setLocale(locale: 'en-GB');
        $sectionTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'SectionMetrics', class: TranslatableInterface::class));
        $sectionTranslation->setTitle(title: 'Metrics');
        $sectionTranslation->setTeaser(teaser: null);
        $sectionTranslation->setBody(body: null);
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
})();
