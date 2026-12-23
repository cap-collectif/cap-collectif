<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\Steps\AbstractStep;

return (static function (): Generator {
    yield 'SectionIntro' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionIntro');
        $section->setType(type: 'introduction');
        $section->setPosition(position: 2);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionVideos' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionVideos');
        $section->setType(type: 'videos');
        $section->setPosition(position: 3);
        $section->setNbObjects(nbObjects: 3);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionProjects' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionProjects');
        $section->setType(type: 'projects');
        $section->setPosition(position: 4);
        $section->setNbObjects(nbObjects: 4);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionThemes' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionThemes');
        $section->setType(type: 'themes');
        $section->setPosition(position: 5);
        $section->setNbObjects(nbObjects: 4);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: ['themes']);
    };

    yield 'SectionNews' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionNews');
        $section->setType(type: 'news');
        $section->setPosition(position: 6);
        $section->setNbObjects(nbObjects: 3);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: ['blog']);
    };

    yield 'SectionEvents' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionEvents');
        $section->setType(type: 'events');
        $section->setPosition(position: 7);
        $section->setNbObjects(nbObjects: 3);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: ['calendar']);
    };

    yield 'SectionNewsletter' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionNewsletter');
        $section->setType(type: 'newsletter');
        $section->setPosition(position: 8);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: ['newsletter']);
    };

    yield 'SectionSocialNetworks' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionSocialNetworks');
        $section->setType(type: 'social-networks');
        $section->setPosition(position: 9);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionMetrics' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionMetrics');
        $section->setType(type: 'metrics');
        $section->setPosition(position: 11);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionCustomEnabled' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionCustomEnabled');
        $section->setType(type: 'custom');
        $section->setPosition(position: 12);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionCustomDisabled' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionCustomDisabled');
        $section->setType(type: 'custom');
        $section->setPosition(position: 13);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionProposals' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionProposals');
        $section->setType(type: 'proposals');
        $section->setPosition(position: 11);
        $section->setNbObjects(nbObjects: 8);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
        $section->setStep(step: $fixtures->getReference(name: 'collectstep1', class: AbstractStep::class));
    };

    yield 'SectionQuestion' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionQuestion');
        $section->setType(type: 'proposals');
        $section->setPosition(position: 11);
        $section->setNbObjects(nbObjects: 8);
        $section->setEnabled(enabled: true);
        $section->setAssociatedFeatures(associatedFeatures: []);
        $section->setStep(step: $fixtures->getReference(name: 'collectQuestionVoteAvecClassement', class: AbstractStep::class));
    };

    yield 'SectionProjectsMap' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionProjectsMap');
        $section->setType(type: 'projectsMap');
        $section->setPosition(position: 14);
        $section->setNbObjects(nbObjects: null);
        $section->setEnabled(enabled: true);
        $section->setCenterLatitude(centerLatitude: 48.848578564165784);
        $section->setCenterLongitude(centerLongitude: 2.3884014755569796);
        $section->setZoomMap(zoomMap: 10);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };

    yield 'SectionCarrousel' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionCarrousel');
        $section->setType(type: 'carrousel');
        $section->setPosition(position: 15);
        $section->setNbObjects(nbObjects: 8);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
        $section->setIsLegendEnabledOnImage(isLegendEnabledOnImage: true);
    };

    yield 'SectionCarrouselHighlighted' => static function (PlatformFixtures $fixtures): Generator {
        $section = new Section();

        yield $section;
        $section->setId(id: 'sectionCarrouselHighlighted');
        $section->setType(type: 'carrouselHighlighted');
        $section->setPosition(position: 16);
        $section->setNbObjects(nbObjects: 8);
        $section->setEnabled(enabled: false);
        $section->setAssociatedFeatures(associatedFeatures: []);
    };
})();
