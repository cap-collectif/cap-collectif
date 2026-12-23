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
        $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $projectAuthor->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
    };
})();
