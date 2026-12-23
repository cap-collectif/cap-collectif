<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'pa1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
    };

    yield 'pa2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:02'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
    };

    yield 'pa3' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:03'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p3', class: Project::class));
    };

    yield 'pa4' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:04'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p4', class: Project::class));
    };

    yield 'pa5' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-02-02 00:00:05'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p5', class: Project::class));
    };

    yield 'pa6' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-05-02'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
    };

    yield 'pa7' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:06'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p7', class: Project::class));
    };

    yield 'pa8' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-05-02 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
    };

    yield 'pa9' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-01-01 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p9', class: Project::class));
    };

    yield 'pa10' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:07'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p10', class: Project::class));
    };

    yield 'pa11' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:08'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p11', class: Project::class));
    };

    yield 'pa12' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:09'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p12', class: Project::class));
    };

    yield 'pa13' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-03 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user3', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p13', class: Project::class));
    };

    yield 'pa14' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:10'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p14', class: Project::class));
    };

    yield 'pa15' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:11'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p15', class: Project::class));
    };

    yield 'pa16' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:12'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p16', class: Project::class));
    };

    yield 'pa17' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-05-16 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p17', class: Project::class));
    };

    yield 'pa18' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-05-16 00:00:02'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p18', class: Project::class));
    };

    yield 'pa19' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:13'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p19', class: Project::class));
    };

    yield 'pa20' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:14'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p20', class: Project::class));
    };

    yield 'pa21' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:15'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p21', class: Project::class));
    };

    yield 'pa22' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-05-02 00:00:03'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p21', class: Project::class));
    };

    yield 'pa23' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:15'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p22', class: Project::class));
    };

    yield 'pa24' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04 00:00:16'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p23', class: Project::class));
    };

    yield 'pa25' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-05 00:00:02'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'project25', class: Project::class));
    };

    yield 'pa26' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-05 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectIdf', class: Project::class));
    };

    yield 'pa27' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:12'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userJpec', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectExport', class: Project::class));
    };

    yield 'pa28' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:11'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectCannabis', class: Project::class));
    };

    yield 'pa29' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:10'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectCorona', class: Project::class));
    };

    yield 'pa30' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-10-01 00:00:07'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectCafetier', class: Project::class));
    };

    yield 'pa31' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-02  00:00:02'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userVincent', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectFood', class: Project::class));
    };

    yield 'pa32' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectOculusQuest', class: Project::class));
    };

    yield 'pa33' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:08'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectConfinement', class: Project::class));
    };

    yield 'pa34' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:03'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectWysiwyg', class: Project::class));
    };

    yield 'pa35' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:04'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectArchived', class: Project::class));
    };

    yield 'pa36' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2021-05-01 00:00:07'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectIdf3', class: Project::class));
    };

    yield 'pa37' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:07'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'userTheo', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
    };

    yield 'pa38' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:05'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectWithAnonymousQuestionnaire', class: Project::class));
    };

    yield 'pa39' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2020-09-01 00:00:06'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectWithPhoneVerifiedRequirement', class: Project::class));
    };

    yield 'pa40' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2022-07-20 00:00:01'));
        $projectAuthor->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'rapportEvaluation', class: Project::class));
    };

    yield 'pa41' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2022-07-20 00:00:01'));
        $projectAuthor->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectOrgaVisibilityMe', class: Project::class));
    };

    yield 'pa42' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2022-07-20 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectProposalArchiving', class: Project::class));
    };

    yield 'pa43' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2022-07-20 00:00:01'));
        $projectAuthor->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectOrgaVisibilityAdminAndMe', class: Project::class));
    };

    yield 'pa44' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2024-08-01 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectWorkflowVote', class: Project::class));
    };

    yield 'pa45' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2024-08-01 00:00:01'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectWorkflowVote2', class: Project::class));
    };

    yield 'pa46' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-03 06:00:00'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectForEmailingCollectVote', class: Project::class));
    };

    yield 'pa47' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-03 06:00:00'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectForEmailingSelectionVote', class: Project::class));
    };

    yield 'pa48' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-03 06:00:00'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectForEmailingConsultation', class: Project::class));
    };

    yield 'pa49' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2025-12-01 12:00:00'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectPetitionThreshold', class: Project::class));
    };

    yield 'pa50' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2025-12-01 12:05:00'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectPetitionClosedStep', class: Project::class));
    };
})();
