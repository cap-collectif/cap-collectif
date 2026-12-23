<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ProjectType;

return (static function (): Generator {
    yield 'projectType1' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 1);
        $projectType->setTitle(title: 'project.types.callForProject');
        $projectType->setSlug(slug: 'call-for-projects');
        $projectType->setColor(color: '#d9534f');
    };

    yield 'projectType2' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 2);
        $projectType->setTitle(title: 'global.consultation');
        $projectType->setSlug(slug: 'consultation');
        $projectType->setColor(color: '#337ab7');
    };

    yield 'projectType3' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 3);
        $projectType->setTitle(title: 'project.types.interpellation');
        $projectType->setSlug(slug: 'interpellation');
        $projectType->setColor(color: '#5cb85c');
    };

    yield 'projectType4' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 4);
        $projectType->setTitle(title: 'project.types.participatoryBudgeting');
        $projectType->setSlug(slug: 'participatory-budgeting');
        $projectType->setColor(color: '#5bc0de');
    };

    yield 'projectType5' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 5);
        $projectType->setTitle(title: 'project.types.petition');
        $projectType->setSlug(slug: 'petition');
        $projectType->setColor(color: '#f0ad4e');
    };

    yield 'projectType6' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 6);
        $projectType->setTitle(title: 'project.types.publicInquiry');
        $projectType->setSlug(slug: 'public-inquiry');
        $projectType->setColor(color: '#337ab7');
    };

    yield 'projectType7' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 7);
        $projectType->setTitle(title: 'global.questionnaire');
        $projectType->setSlug(slug: 'questionnaire');
        $projectType->setColor(color: '#999999');
    };

    yield 'projectType8' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 8);
        $projectType->setTitle(title: 'project.types.suggestionBox');
        $projectType->setSlug(slug: 'suggestion-box');
        $projectType->setColor(color: '#f0ad4e');
    };

    yield 'projectType9' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 9);
        $projectType->setTitle(title: 'global.debate');
        $projectType->setSlug(slug: 'debate');
        $projectType->setColor(color: '#7ED6DF');
    };

    yield 'projectType10' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 10);
        $projectType->setTitle(title: 'voting');
        $projectType->setSlug(slug: 'voting');
        $projectType->setColor(color: '#999999');
    };

    yield 'projectType11' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 11);
        $projectType->setTitle(title: 'project.types.questionAnswer');
        $projectType->setSlug(slug: 'question-answer');
        $projectType->setColor(color: '#999999');
    };

    yield 'projectType12' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 12);
        $projectType->setTitle(title: 'project.types.participatoryFunding');
        $projectType->setSlug(slug: 'participatory-funding');
        $projectType->setColor(color: '#5bc0de');
    };

    yield 'projectType13' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 13);
        $projectType->setTitle(title: 'project.types.mutualHelp');
        $projectType->setSlug(slug: 'mutual-help');
        $projectType->setColor(color: '#999999');
    };

    yield 'projectType14' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 14);
        $projectType->setTitle(title: 'project.types.concertation');
        $projectType->setSlug(slug: 'concertation');
        $projectType->setColor(color: '#999999');
    };

    yield 'projectType15' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 15);
        $projectType->setTitle(title: 'project.types.inquiry');
        $projectType->setSlug(slug: 'inquiry');
        $projectType->setColor(color: '#337ab7');
    };

    yield 'projectType16' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 16);
        $projectType->setTitle(title: 'project.types.callForApplications');
        $projectType->setSlug(slug: 'call-for-applications');
        $projectType->setColor(color: '#999999');
    };

    yield 'projectType17' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 17);
        $projectType->setTitle(title: 'project.types.quizz');
        $projectType->setSlug(slug: 'quizz');
        $projectType->setColor(color: '#999999');
    };

    yield 'projectType18' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 18);
        $projectType->setTitle(title: 'project.types.testimony');
        $projectType->setSlug(slug: 'testimony');
        $projectType->setColor(color: '#999999');
    };

    yield 'projectType19' => static function (PlatformFixtures $fixtures): Generator {
        $projectType = new ProjectType();

        yield $projectType;
        $projectType->setId(id: 19);
        $projectType->setTitle(title: 'project.types.publicConsultation');
        $projectType->setSlug(slug: 'public-consultation');
        $projectType->setColor(color: '#337ab7');
    };
})();
