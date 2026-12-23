<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectType;
use Capco\AppBundle\Entity\Theme;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'priorModerationEmailProject' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'priorModerationEmailProject');
        $project->setTitle(title: 'Cypress moderation email confirmation');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01')));
        $project->setVisibility(visibility: 2);
    };

    yield 'priorModerationProject' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'priorModerationProject');
        $project->setTitle(title: 'Cypress prior moderation');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01')));
        $project->setVisibility(visibility: 2);
    };

    yield 'p1' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project1');
        $project->setTitle(title: 'Croissance, innovation, disruption');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType3', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $project->setVideo(video: 'http://www.youtube.com/embed/A3PDXmYoF5U?autoplay=1');
        $project->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 1 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 1 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 1 days'));
        $project->setOpinionsRankingThreshold(opinionsRankingThreshold: 60);
        $project->setVersionsRankingThreshold(versionsRankingThreshold: 20);
        $project->setVisibility(visibility: 2);
        $project->setOpinionCanBeFollowed(opinionCanBeFollowed: true);
        $project->setLocale(locale: null);
    };

    yield 'p2' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project2');
        $project->setTitle(title: 'Stratégie technologique de l\'Etat et services publics');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProject2', class: Media::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 2 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 2 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 2 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p3' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project3');
        $project->setTitle(title: 'Transformation numérique des relations');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType3', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setVisibility(visibility: 2);
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 3 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 3 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 3 days'));
    };

    yield 'p4' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project4');
        $project->setTitle(title: 'Projet vide');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 4 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 4 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 4 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p5' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project5');
        $project->setTitle(title: 'Projet de loi Renseignement');
        $project->setCreator(creator: $fixtures->getReference(name: 'user2', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $project->setVideo(video: 'http://www.youtube.com/embed/wTcNtgA6gHs?autoplay=1');
        $project->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 5 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 5 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 5 days'));
        $project->setOpinionsRankingThreshold(opinionsRankingThreshold: 60);
        $project->setVersionsRankingThreshold(versionsRankingThreshold: 20);
        $project->setVisibility(visibility: 2);
    };

    yield 'p6' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project6');
        $project->setTitle(title: 'Budget Participatif Rennes');
        $project->setCreator(creator: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 6 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 6 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 6 days'));
        $project->setVisibility(visibility: 2);
        $project->setOpinionCanBeFollowed(opinionCanBeFollowed: true);
        $project->setIsProposalStepSplitViewEnabled(isProposalStepSplitViewEnabled: true);
    };

    yield 'p7' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project7');
        $project->setTitle(title: 'Dépot avec selection vote budget');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 7 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 7 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 7 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p8' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project8');
        $project->setTitle(title: 'Projet avec questionnaire');
        $project->setCreator(creator: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType7', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 8 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 8 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 8 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p9' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project9');
        $project->setTitle(title: 'Appel à projets');
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType1', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 9 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 9 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 9 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p10' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project10');
        $project->setTitle(title: 'Dépôt avec selection vote simple');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 10 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 10 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 10 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p11' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project11');
        $project->setTitle(title: 'Budget avec vote limité');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 11 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 11 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 11 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p12' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project12');
        $project->setTitle(title: 'Projet sans étapes participatives');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProject4', class: Media::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 12 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 12 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 12 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p13' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project13');
        $project->setTitle(title: 'Projet avec une étape de participation en continue');
        $project->setCreator(creator: $fixtures->getReference(name: 'user3', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 13 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 13 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 13 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p14' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project14');
        $project->setTitle(title: 'Projet à venir');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 14 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 14 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 14 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p15' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project15');
        $project->setTitle(title: 'BP avec vote classement');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 15 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 15 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 15 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p16' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project16');
        $project->setTitle(title: 'Le P16 un projet à base de riz');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 16 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 16 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 16 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p17' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'ProjectAccessibleForMeOnly');
        $project->setTitle(title: 'Project pour La Force (visible par mauriau seulement)');
        $project->setCreator(creator: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 17 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 17 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 17 days'));
        $project->setVisibility(visibility: 0);
    };

    yield 'p18' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'ProjectAccessibleForAdminOnly');
        $project->setTitle(title: 'Qui doit conquérir le monde ? | Visible par les admins seulement');
        $project->setCreator(creator: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 18 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 18 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 18 days'));
        $project->setVisibility(visibility: 1);
    };

    yield 'p19' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'ProjectAccessibleForMeOnlyByAdmin');
        $project->setTitle(title: 'Project pour la création de la capCoBeer (visible par admin seulement)');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType8', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 19 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 19 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 19 days'));
        $project->setVisibility(visibility: 0);
    };

    yield 'p20' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'ProjectWithCustomAccess');
        $project->setTitle(title: 'Un avenir meilleur pour les nains de jardins (custom access)');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType7', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 20 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 20 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 20 days'));
        $project->setVisibility(visibility: 3);
        $project->setRestrictedViewerGroups(restrictedViewerGroups: [$fixtures->getReference(name: 'group2', class: Group::class), $fixtures->getReference(name: 'group3', class: Group::class)]);
    };

    yield 'p21' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project21');
        $project->setTitle(title: 'Questions/Responses');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 21 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 21 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 21 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'p22' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'externalProject');
        $project->setTitle(title: 'Projet externe');
        $project->setCreator(creator: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 22 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 22 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 22 days'));
        $project->setVisibility(visibility: 2);
        $project->setExternalVotesCount(externalVotesCount: 86);
        $project->setExternalParticipantsCount(externalParticipantsCount: 69);
        $project->setExternalContributionsCount(externalContributionsCount: 51);
        $project->setIsExternal(isExternal: true);
        $project->setExternalLink(link: 'http://projet.noob.fr');
    };

    yield 'p23' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'externalProjectWithoutCounter');
        $project->setTitle(title: 'Projet externe sans compteur');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 23 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 23 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 23 days'));
        $project->setVisibility(visibility: 2);
        $project->setIsExternal(isExternal: true);
        $project->setExternalLink(link: 'http://projet.noob.fr');
    };

    yield 'p24' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectGroup2');
        $project->setTitle(title: 'Projet pour le group2');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 24 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 24 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 24 days'));
        $project->setVisibility(visibility: 3);
        $project->setIsExternal(isExternal: true);
        $project->setExternalLink(link: 'http://projet.noob.fr');
        $project->setRestrictedViewerGroups(restrictedViewerGroups: [$fixtures->getReference(name: 'group2', class: Group::class)]);
    };

    yield 'project25' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project25');
        $project->setTitle(title: 'Projet avec beaucoup d\'opinions');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $project->setVideo(video: 'http://www.youtube.com/embed/wTcNtgA6gHs?autoplay=1');
        $project->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 25 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 25 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 25 days'));
        $project->setOpinionsRankingThreshold(opinionsRankingThreshold: 60);
        $project->setVersionsRankingThreshold(versionsRankingThreshold: 20);
        $project->setVisibility(visibility: 2);
    };

    yield 'project26' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project26');
        $project->setTitle(title: 'Projet avec un nom beaucoup trop long keLcoaTLH0H80tMrny6JEzBv7wz0n8h7ginD3N6YdY69Vay4Xcf1GXYwPNQ9TVVgZwvI2G8O8Kr4eRBTdeH5Dc7F0M4AcA8Sn9FWWDvLS8CiFx6M8N2bkXnNjec6r0rGCihR6NyLFS4GizM5uJkkd3Z8sQhxqP5lbbCWz0dFCr3t6Y549RVObvRz1YitlwMRwLk6yKICo2RKXf5w1f1cSFaZH');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $project->setVideo(video: 'http://www.youtube.com/embed/wTcNtgA6gHs?autoplay=1');
        $project->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2019-01-01'))->modify(modifier: '- 25 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2019-01-01'))->modify(modifier: '- 25 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2019-01-01'))->modify(modifier: '- 25 days'));
        $project->setOpinionsRankingThreshold(opinionsRankingThreshold: 60);
        $project->setVersionsRankingThreshold(versionsRankingThreshold: 20);
        $project->setVisibility(visibility: 2);
    };

    yield 'p27' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'englishProject');
        $project->setTitle(title: 'English Project');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType1', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 26 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 26 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 26 days'));
        $project->setLocale(locale: $fixtures->getReference(name: 'locale_anglais', class: Locale::class));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectAnalyse' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectAnalyse');
        $project->setTitle(title: 'Project Analyse');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-01-01'))->modify(modifier: '- 22 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-01-01'))->modify(modifier: '- 22 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-01-01'))->modify(modifier: '- 22 days'));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectIdf' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectIdf');
        $project->setTitle(title: 'Budget Participatif IdF');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-01-04 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-01-04 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-01-04 12:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectFood' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectFood');
        $project->setTitle(title: 'Food project');
        $project->setCreator(creator: $fixtures->getReference(name: 'userVincent', class: User::class));
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProjectFood', class: Media::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-09-15 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-09-15 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-09-15 12:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectCorona' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectCorona');
        $project->setTitle(title: 'Solidarité Covid-19');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProjectCorona', class: Media::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType8', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-03-16 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-03-16 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-03-16 12:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectExport' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectExport');
        $project->setTitle(title: 'Projet pour consolider les exports');
        $project->setCreator(creator: $fixtures->getReference(name: 'userJpec', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType8', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-16 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-16 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-16 12:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectCannabis' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectCannabis');
        $project->setTitle(title: 'Débat sur le cannabis');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'imageCannabis', class: Media::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-17 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-17 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-17 12:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectMultiDebate' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectMultiDebate');
        $project->setTitle(title: 'Débats sur la vie');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'imageCannabis', class: Media::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-17 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-17 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-17 12:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectCafetier' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectCafetier');
        $project->setTitle(title: 'Sauvons nos cafés');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-18 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-18 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-18 12:00:00')));
        $project->setVisibility(visibility: 2);
        $project->setCover(cover: $fixtures->getReference(name: 'imageCafe', class: Media::class));
        $project->setAddress(address: '[{"address_components": [  {"long_name": "6","short_name": "6","types": [ "street_number" ] },  {"long_name": "Rue Descartes","short_name": "Rue Descartes","types": [ "route" ] },  {"long_name": "Paris","short_name": "Paris","types": [ "locality", "political" ] },  {"long_name": "Département de Paris","short_name": "Département de Paris","types": [ "administrative_area_level_2", "political" ] },  {"long_name": "Île-de-France","short_name": "IDF","types": [ "administrative_area_level_1", "political" ] },  {"long_name": "France","short_name": "FR","types": [ "country", "political" ] },  {"long_name": "75005","short_name": "75005","types": [ "postal_code" ] }],"formatted_address": "6 Rue Descartes, 75005 Paris, France","geometry": {  "bounds": {"northeast": { "lat": 48.847207, "lng": 2.3485302 },"southwest": { "lat": 48.8470684, "lng": 2.3483977 } },  "location": {"lat": 48.8471578,"lng": 2.3484722 },  "location_type": "ROOFTOP",  "viewport": {"northeast": { "lat": 48.8484866802915, "lng": 2.349812930291502 },"southwest": { "lat": 48.8457887197085, "lng": 2.347114969708498 } }},"place_id": "ChIJNYpNEuZx5kcRceTkIv6AC1k","types": [ "premise" ]} ]');
    };

    yield 'projectOculusQuest' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectOculusQuest');
        $project->setTitle(title: 'Débat sur l\'Oculus Quest');
        $project->setCreator(creator: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'imageOculus', class: Media::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-19 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-19 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-19 12:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectConfinement' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectConfinement');
        $project->setTitle(title: 'Débat du mois');
        $project->setCreator(creator: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'imageConfinement', class: Media::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectWysiwyg' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectWysiwyg');
        $project->setTitle(title: 'Débat Wysiwyg');
        $project->setCreator(creator: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'imageCereale', class: Media::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectArchived' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectArchived');
        $project->setTitle(title: 'Projet Archivé');
        $project->setCreator(creator: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $project->setCover(cover: $fixtures->getReference(name: 'imageArchived', class: Media::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setVisibility(visibility: 2);
        $project->setArchived(archived: true);
    };

    yield 'projectIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectIdf3');
        $project->setTitle(title: 'Budget Participatif IdF 3');
        $project->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2021-05-01 12:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2021-05-01 12:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2021-05-01 12:00:00')));
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $project->setIsProposalStepSplitViewEnabled(isProposalStepSplitViewEnabled: true);
    };

    yield 'projectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectWithOwner');
        $project->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $project->setTitle(title: 'Projet avec administrateur de projet');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType2', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectWithAnonymousQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectWithAnonymousQuestionnaire');
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $project->setTitle(title: 'Projet avec questionnaire anonyme');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType7', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-06-19 13:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectWithPhoneVerifiedRequirement' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectWithPhoneVerifiedRequirement');
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $project->setTitle(title: 'Projet condition requise SMS');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2017-03-19 13:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2017-03-19 13:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-06-19 13:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectDebateOpenWithoutVote' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectDebateOpenWithoutVote');
        $project->setTitle(title: 'Débats ouvert sans vote');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2022-01-03 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
    };

    yield 'rapportEvaluation' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'rapportEvaluation');
        $project->setTitle(title: 'Rapport d\'évaluation 6 (AR6)');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2022-01-03 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'projectOrgaVisibilityMe' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectOrgaVisibilityMe');
        $project->setTitle(title: 'projectOrgaVisibilityMe');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType9', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2022-01-03 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 0);
        $project->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
    };

    yield 'projectOrgaVisibilityAdminAndMe' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectOrgaVisibilityAdminAndMe');
        $project->setTitle(title: 'Budget Participatif d\'organisation');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2022-01-03 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
    };

    yield 'projectProposalArchiving' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectProposalArchiving');
        $project->setTitle(title: 'BP avec archivage des propositions');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2023-07-01 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'projectWorkflowVote' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectWorkflowVote');
        $project->setTitle(title: 'BP vote parcours');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2024-08-01 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'projectWorkflowVote2' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectWorkflowVote2');
        $project->setTitle(title: 'BP vote parcours min 2 max 2');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2024-08-01 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'projectWorkflowCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectWorkflowCollectVote');
        $project->setTitle(title: 'BP vote étape de dépôt');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2024-08-01 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'projectWithOnlyOtherStepOpen' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectWithOnlyOtherStepOpen');
        $project->setTitle(title: 'BP avec étape personalisée ouverte');
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType4', class: ProjectType::class));
        $createdAt = (new DateTime(datetime: '2023-07-01 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'projectForEmailingCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectForEmailingCollectVote');
        $project->setTitle(title: 'Projet pour campagne (vote au dépôt)');
        $createdAt = (new DateTime(datetime: '2025-07-03 06:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
    };

    yield 'projectForEmailingSelectionVote' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectForEmailingSelectionVote');
        $project->setTitle(title: 'Projet pour campagne (vote à la sélection)');
        $createdAt = (new DateTime(datetime: '2025-07-03 06:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
    };

    yield 'projectForEmailingConsultation' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectForEmailingConsultation');
        $project->setTitle(title: 'Projet pour campagne (consultation)');
        $createdAt = (new DateTime(datetime: '2025-07-03 06:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
    };

    yield 'project28' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'ProjectWithCustomAccess2');
        $project->setTitle(title: 'Twilight est un bon film (custom access)');
        $project->setCreator(creator: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $project->setProjectType(projectType: $fixtures->getReference(name: 'projectType7', class: ProjectType::class));
        $project->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 20 days'));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 20 days'));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01'))->modify(modifier: '- 20 days'));
        $project->setVisibility(visibility: 3);
        $project->setRestrictedViewerGroups(restrictedViewerGroups: [$fixtures->getReference(name: 'group2', class: Group::class), $fixtures->getReference(name: 'group3', class: Group::class)]);
    };

    yield 'projectPetitionThreshold' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectPetitionThreshold');
        $project->setTitle(title: 'Pétitions avec seuil et archivage automatique');
        $createdAt = (new DateTime(datetime: '2025-12-01 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'projectPetitionClosedStep' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectPetitionClosedStep');
        $project->setTitle(title: 'Pétitions avec seuil (étape terminée)');
        $createdAt = (new DateTime(datetime: '2025-12-01 12:05:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };
})();
