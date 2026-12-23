<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Section\Section;

return (static function (): Generator {
    yield 'SectionIntro' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'introduction');
        $section->setPosition(position: 1);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionVideos' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'videos');
        $section->setPosition(position: 3);
        $section->setNbObjects(nbObjects: 3);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionProjects' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'projects');
        $section->setPosition(position: 4);
        $section->setNbObjects(nbObjects: 4);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionThemes' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'themes');
        $section->setPosition(position: 5);
        $section->setNbObjects(nbObjects: 4);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: ['themes']);
    };

    yield 'SectionNews' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'news');
        $section->setPosition(position: 7);
        $section->setNbObjects(nbObjects: 3);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: ['blog']);
    };

    yield 'SectionEvents' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'events');
        $section->setPosition(position: 8);
        $section->setNbObjects(nbObjects: 3);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: ['calendar']);
    };

    yield 'SectionNewsletter' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'newsletter');
        $section->setPosition(position: 9);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: ['newsletter']);
    };

    yield 'SectionSocialNetworks' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'social-networks');
        $section->setPosition(position: 9);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionMetrics' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'metrics');
        $section->setPosition(position: 11);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: false);
        $section->setMetricsToDisplayBasics(metricsToDisplayBasics: true);
        $section->setMetricsToDisplayEvents(metricsToDisplayEvents: true);
        $section->setMetricsToDisplayProjects(metricsToDisplayProjects: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionProposals' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'proposals');
        $section->setPosition(position: 10);
        $section->setNbObjects(nbObjects: 3);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionProjectsMap' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionProjectsMap');
        $section->setType(type: 'projectsMap');
        $section->setPosition(position: 12);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionCarrouselHighlighted' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'carrouselHighlighted');
        $section->setPosition(position: 2);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionCarrousel' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setType(type: 'carrousel');
        $section->setPosition(position: 15);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
        $section->setIsLegendEnabledOnImage(isLegendEnabledOnImage: true);
    };
})();
