<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'projectBP' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'projectBP');
        $project->setTitle(title: 'BP 100 propal');
        $project->setCreator(creator: $fixtures->getReference(name: 'userMax', class: User::class));
        $project->setCreatedAt(value: (new DateTime(datetime: '2024-02-01 00:00:00')));
        $project->setUpdatedAt(value: (new DateTime(datetime: '2024-02-01 00:00:00')));
        $project->setPublishedAt(publishedAt: (new DateTime(datetime: '2024-02-01 00:00:00')));
        $project->setVisibility(visibility: 2);
    };

    yield 'qaProjectPetitionThreshold' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'qaProjectPetitionThreshold');
        $project->setTitle(title: 'Pétitions avec seuil et archivage automatique (QA)');
        $createdAt = (new DateTime(datetime: '2025-12-01 12:00:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setCreator(creator: $fixtures->getReference(name: 'userMax', class: User::class));
    };

    yield 'qaProjectPetitionClosedStep' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setId(id: 'qaProjectPetitionClosedStep');
        $project->setTitle(title: 'Pétitions avec seuil, étape terminée (QA)');
        $createdAt = (new DateTime(datetime: '2025-12-01 12:05:00'));
        $project->setCreatedAt(value: $createdAt);
        $project->setUpdatedAt(value: $createdAt);
        $project->setPublishedAt(publishedAt: $createdAt);
        $project->setVisibility(visibility: 2);
        $project->setCreator(creator: $fixtures->getReference(name: 'userMax', class: User::class));
    };
})();
