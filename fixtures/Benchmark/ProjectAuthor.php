<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'pa1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'admin', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'project1', class: Project::class));
    };

    yield 'pa2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'admin', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'project2', class: Project::class));
    };

    yield 'pa3' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'admin', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'project3', class: Project::class));
    };

    yield 'pa4' => static function (PlatformFixtures $fixtures): Generator {
        $projectAuthor = new ProjectAuthor();

        yield $projectAuthor;
        $projectAuthor->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-04'));
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'admin', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'projectDebate', class: Project::class));
    };
})();
