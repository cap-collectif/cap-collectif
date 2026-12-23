<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Project;

return (static function (): Generator {
    yield 'p1' => static function (PlatformFixtures $fixtures): Generator {
        $project = new Project();

        yield $project;
        $project->setTitle(title: 'Projet participatif');
        $project->setCover(cover: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $project->setPublishedAt(publishedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
        $project->setOpinionsRankingThreshold(opinionsRankingThreshold: 60);
        $project->setVersionsRankingThreshold(versionsRankingThreshold: 20);
        $project->setVisibility(visibility: 2);
        $project->setOpinionCanBeFollowed(opinionCanBeFollowed: false);
    };
})();
