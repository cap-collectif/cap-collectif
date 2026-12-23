<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\District\ProjectDistrictPositioner;
use Capco\AppBundle\Entity\Project;

return (static function (): Generator {
    yield 'projectDistrictPositioner1' => static function (PlatformFixtures $fixtures): Generator {
        $projectDistrictPositioner = new ProjectDistrictPositioner();

        yield $projectDistrictPositioner;
        $projectDistrictPositioner->setId(id: 'projectDistrictPositioner1');
        $projectDistrictPositioner->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectDistrictPositioner->setDistrict(district: $fixtures->getReference(name: 'globalDistrict1', class: GlobalDistrict::class));
        $projectDistrictPositioner->setPosition(position: 0);
    };

    yield 'projectDistrictPositioner2' => static function (PlatformFixtures $fixtures): Generator {
        $projectDistrictPositioner = new ProjectDistrictPositioner();

        yield $projectDistrictPositioner;
        $projectDistrictPositioner->setId(id: 'projectDistrictPositioner2');
        $projectDistrictPositioner->setDistrict(district: $fixtures->getReference(name: 'globalDistrict2', class: GlobalDistrict::class));
        $projectDistrictPositioner->setPosition(position: 1);
        $projectDistrictPositioner->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
    };

    yield 'projectDistrictPositioner3' => static function (PlatformFixtures $fixtures): Generator {
        $projectDistrictPositioner = new ProjectDistrictPositioner();

        yield $projectDistrictPositioner;
        $projectDistrictPositioner->setId(id: 'projectDistrictPositioner3');
        $projectDistrictPositioner->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $projectDistrictPositioner->setDistrict(district: $fixtures->getReference(name: 'globalDistrict3', class: GlobalDistrict::class));
        $projectDistrictPositioner->setPosition(position: 0);
    };

    yield 'projectDistrictPositioner4' => static function (PlatformFixtures $fixtures): Generator {
        $projectDistrictPositioner = new ProjectDistrictPositioner();

        yield $projectDistrictPositioner;
        $projectDistrictPositioner->setId(id: 'projectDistrictPositioner4');
        $projectDistrictPositioner->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $projectDistrictPositioner->setDistrict(district: $fixtures->getReference(name: 'globalDistrict4', class: GlobalDistrict::class));
        $projectDistrictPositioner->setPosition(position: 1);
    };

    yield 'projectDistrictPositioner5' => static function (PlatformFixtures $fixtures): Generator {
        $projectDistrictPositioner = new ProjectDistrictPositioner();

        yield $projectDistrictPositioner;
        $projectDistrictPositioner->setId(id: 'projectDistrictPositioner5');
        $projectDistrictPositioner->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $projectDistrictPositioner->setDistrict(district: $fixtures->getReference(name: 'globalDistrict5', class: GlobalDistrict::class));
        $projectDistrictPositioner->setPosition(position: 2);
    };

    yield 'projectDistrictPositioner6' => static function (PlatformFixtures $fixtures): Generator {
        $projectDistrictPositioner = new ProjectDistrictPositioner();

        yield $projectDistrictPositioner;
        $projectDistrictPositioner->setId(id: 'projectDistrictPositioner6');
        $projectDistrictPositioner->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $projectDistrictPositioner->setDistrict(district: $fixtures->getReference(name: 'globalDistrict6', class: GlobalDistrict::class));
        $projectDistrictPositioner->setPosition(position: 3);
    };

    yield 'projectDistrictPositioner7' => static function (PlatformFixtures $fixtures): Generator {
        $projectDistrictPositioner = new ProjectDistrictPositioner();

        yield $projectDistrictPositioner;
        $projectDistrictPositioner->setId(id: 'projectDistrictPositioner7');
        $projectDistrictPositioner->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $projectDistrictPositioner->setDistrict(district: $fixtures->getReference(name: 'globalDistrict7', class: GlobalDistrict::class));
        $projectDistrictPositioner->setPosition(position: 4);
    };
})();
