<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectTabCustom;
use Capco\AppBundle\Entity\ProjectTabEvents;
use Capco\AppBundle\Entity\ProjectTabNews;
use Capco\AppBundle\Entity\ProjectTabPresentation;

return (static function (): Generator {
    yield 'projectTabPresentationP1' => static function (PlatformFixtures $fixtures): Generator {
        $projectTabPresentation = new ProjectTabPresentation();

        yield $projectTabPresentation;
        $projectTabPresentation->setId(id: 'projectTabPresentationP1');
        $projectTabPresentation->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectTabPresentation->setTitle(title: 'Présentation');
        $projectTabPresentation->setSlug(slug: 'presentation');
        $projectTabPresentation->setEnabled(enabled: true);
        $projectTabPresentation->setPosition(position: 2);
        $projectTabPresentation->setBody(body: '<p>Contenu de présentation</p>');
    };

    yield 'projectTabNewsP1' => static function (PlatformFixtures $fixtures): Generator {
        $projectTabNews = new ProjectTabNews();

        yield $projectTabNews;
        $projectTabNews->setId(id: 'projectTabNewsP1');
        $projectTabNews->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectTabNews->setTitle(title: 'Actualités');
        $projectTabNews->setSlug(slug: 'actualites');
        $projectTabNews->setEnabled(enabled: true);
        $projectTabNews->setPosition(position: 3);
    };

    yield 'projectTabEventsP1' => static function (PlatformFixtures $fixtures): Generator {
        $projectTabEvents = new ProjectTabEvents();

        yield $projectTabEvents;
        $projectTabEvents->setId(id: 'projectTabEventsP1');
        $projectTabEvents->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectTabEvents->setTitle(title: 'Événements');
        $projectTabEvents->setSlug(slug: 'evenements');
        $projectTabEvents->setEnabled(enabled: true);
        $projectTabEvents->setPosition(position: 1);
    };

    yield 'projectTabCustomP1' => static function (PlatformFixtures $fixtures): Generator {
        $projectTabCustom = new ProjectTabCustom();

        yield $projectTabCustom;
        $projectTabCustom->setId(id: 'projectTabCustomP1');
        $projectTabCustom->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectTabCustom->setTitle(title: 'Infos pratiques');
        $projectTabCustom->setSlug(slug: 'infos-pratiques');
        $projectTabCustom->setEnabled(enabled: false);
        $projectTabCustom->setPosition(position: 4);
        $projectTabCustom->setBody(body: '<p>Contenu personnalisé</p>');
    };
})();
