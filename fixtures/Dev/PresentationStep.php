<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\PresentationStep;

return (static function (): Generator {
    yield 'pstep1' => static function (PlatformFixtures $fixtures): Generator {
        $presentationStep = new PresentationStep();

        yield $presentationStep;
        $presentationStep->setId(id: 'pstep1');
        $presentationStep->setSlug(slug: 'presentation-1');
        $presentationStep->setTitle(title: 'Présentation');
        $presentationStep->setLabel(label: 'Présentation');
        $presentationStep->setIsEnabled(isEnabled: true);
        $presentationStep->setBody(body: 'Insert Long Text here');
    };

    yield 'pstep2' => static function (PlatformFixtures $fixtures): Generator {
        $presentationStep = new PresentationStep();

        yield $presentationStep;
        $presentationStep->setId(id: 'pstep2');
        $presentationStep->setSlug(slug: 'presentation-2');
        $presentationStep->setTitle(title: 'Présentation');
        $presentationStep->setLabel(label: 'Présentation');
        $presentationStep->setIsEnabled(isEnabled: true);
        $presentationStep->setBody(body: 'Insert Long Text here');
    };

    yield 'pstep3' => static function (PlatformFixtures $fixtures): Generator {
        $presentationStep = new PresentationStep();

        yield $presentationStep;
        $presentationStep->setId(id: 'pstep3');
        $presentationStep->setSlug(slug: 'presentation-3');
        $presentationStep->setTitle(title: 'Présentation');
        $presentationStep->setLabel(label: 'Présentation');
        $presentationStep->setIsEnabled(isEnabled: true);
        $presentationStep->setBody(body: 'Insert Long Text here');
    };

    yield 'pstep4' => static function (PlatformFixtures $fixtures): Generator {
        $presentationStep = new PresentationStep();

        yield $presentationStep;
        $presentationStep->setId(id: 'pstep4');
        $presentationStep->setSlug(slug: 'presentation-4');
        $presentationStep->setTitle(title: 'Présentation');
        $presentationStep->setLabel(label: 'Présentation');
        $presentationStep->setIsEnabled(isEnabled: true);
        $presentationStep->setBody(body: 'Insert Long Text here');
    };

    yield 'pstep5' => static function (PlatformFixtures $fixtures): Generator {
        $presentationStep = new PresentationStep();

        yield $presentationStep;
        $presentationStep->setId(id: 'pstep5');
        $presentationStep->setSlug(slug: 'presentation-5');
        $presentationStep->setTitle(title: 'Présentation');
        $presentationStep->setLabel(label: 'Présentation');
        $presentationStep->setIsEnabled(isEnabled: true);
        $presentationStep->setBody(body: 'Insert Long Text here');
    };

    yield 'pstepProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $presentationStep = new PresentationStep();

        yield $presentationStep;
        $presentationStep->setId(id: 'pstepProjectWithOwner');
        $presentationStep->setSlug(slug: 'presentation-project-with-owner');
        $presentationStep->setTitle(title: 'Présentation');
        $presentationStep->setLabel(label: 'Présentation');
        $presentationStep->setIsEnabled(isEnabled: true);
        $presentationStep->setBody(body: 'Je suis un projet qui contient un administrateur de projet (dit owner en API)');
    };

    yield 'pstepProjectArchived' => static function (PlatformFixtures $fixtures): Generator {
        $presentationStep = new PresentationStep();

        yield $presentationStep;
        $presentationStep->setId(id: 'pstepProjectArchived');
        $presentationStep->setSlug(slug: 'presentation-project-archived');
        $presentationStep->setTitle(title: 'Présentation');
        $presentationStep->setLabel(label: 'Présentation');
        $presentationStep->setIsEnabled(isEnabled: true);
        $presentationStep->setBody(body: 'Je suis un projet archivé');
    };
})();
