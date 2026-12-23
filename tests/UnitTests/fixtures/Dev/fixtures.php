<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;

return (static function (): Generator {
    yield 'project' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->addAuthor(projectAuthor: $fixtures->getReference(name: 'author', class: ProjectAuthor::class));
    };

    yield 'author' => static function (PlatformFixtures $fixtures): Generator {
        $author = new ProjectAuthor();

        yield $author;
        $author->setProject(project: $fixtures->getReference(name: 'project', class: Project::class));
    };
})();
