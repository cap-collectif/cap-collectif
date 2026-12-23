<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Group;

return (static function (): Generator {
    yield 'group1' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'group1');
        $group->setTitle(title: 'Super-administrateur');
        $group->setDescription(description: 'Droits d\'administration complet');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-01 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-01-01 00:00:00'));
    };

    yield 'group2' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'group2');
        $group->setTitle(title: 'Agent de la ville');
        $group->setDescription(description: 'Lorem ipsum dolor sit amet sapien estiam');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-02 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-01-02 00:00:00'));
    };

    yield 'group3' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'group3');
        $group->setTitle(title: 'Utilisateurs');
        $group->setDescription(description: 'Lorem ipsum dolor sit amet sapien estiam');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-03 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-01-03 00:00:00'));
    };

    yield 'group4' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'group4');
        $group->setTitle(title: 'Comité de suvi');
        $group->setDescription(description: 'Lorem ipsum dolor sit amet sapien estiam');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-04 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-01-04 00:00:00'));
    };

    yield 'group5' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'group5');
        $group->setTitle(title: 'Direction Culture');
        $group->setDescription(description: 'Droits qui concernent la direction de culture');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-05 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-01-05 00:00:00'));
    };

    yield 'group6' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'group6');
        $group->setTitle(title: 'Projet 2');
        $group->setDescription(description: 'Droits sur le projet 2');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-06 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-01-06 00:00:00'));
    };

    yield 'group7' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'group7');
        $group->setTitle(title: 'Evaluers on proposal2');
        $group->setDescription(description: 'Evaluers on proposal2');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-06 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-01-06 00:00:00'));
    };

    yield 'group8' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'group8');
        $group->setTitle(title: 'Evaluers on proposal3');
        $group->setDescription(description: 'Evaluers on proposal3');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2017-01-06 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-01-06 00:00:00'));
    };

    yield 'groupEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $group = new Group();

        yield $group;
        $group->setId(id: 'groupEmailing');
        $group->setTitle(title: 'Destinataires');
        $group->setDescription(description: 'Pour une campagne d\'emailing');
        $group->setCreatedAt(createdAt: new DateTime(datetime: '2025-01-01 00:00:00'));
        $group->setUpdatedAt(updatedAt: new DateTime(datetime: '2025-01-01 00:00:00'));
    };
})();
