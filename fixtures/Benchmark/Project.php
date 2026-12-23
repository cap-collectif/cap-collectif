<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'project1' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project1');
        $project->setTitle(title: 'project-1');
        $project->setSlug(slug: 'project-1');
        $project->addAuthor(projectAuthor: $fixtures->getReference(name: 'pa1', class: ProjectAuthor::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'admin', class: User::class));
        $project->setPublishedAt(publishedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
        $project->setVisibility(visibility: 2);
    };

    yield 'project2' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project2');
        $project->setTitle(title: 'project-2');
        $project->setSlug(slug: 'project-2');
        $project->addAuthor(projectAuthor: $fixtures->getReference(name: 'pa2', class: ProjectAuthor::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'admin', class: User::class));
        $project->setPublishedAt(publishedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
        $project->setVisibility(visibility: 2);
    };

    yield 'project3' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'project3');
        $project->setTitle(title: 'project-proposals');
        $project->setSlug(slug: 'project-proposals');
        $project->addAuthor(projectAuthor: $fixtures->getReference(name: 'pa3', class: ProjectAuthor::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'admin', class: User::class));
        $project->setPublishedAt(publishedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
        $project->setVisibility(visibility: 2);
    };

    yield 'projectDebate' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectDebate');
        $project->setTitle(title: 'Projet Débat');
        $project->setSlug(slug: 'project-debate');
        $project->addAuthor(projectAuthor: $fixtures->getReference(name: 'pa4', class: ProjectAuthor::class));
        $project->setCreator(creator: $fixtures->getReference(name: 'admin', class: User::class));
        $project->setPublishedAt(publishedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
        $project->setVisibility(visibility: 2);
    };
})();
