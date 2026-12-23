<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\UserGroup;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'userGroup1' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup1');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group1', class: Group::class));
    };

    yield 'userGroup2' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup2');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group1', class: Group::class));
    };

    yield 'userGroup3' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup3');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group1', class: Group::class));
    };

    yield 'userGroup4' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup4');
        $userGroup->setUser(user: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group1', class: Group::class));
    };

    yield 'userGroup5' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup5');
        $userGroup->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group1', class: Group::class));
    };

    yield 'userGroup6' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup6');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group2', class: Group::class));
    };

    yield 'userGroup7' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup7');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user503', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group2', class: Group::class));
    };

    yield 'userGroup141' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup141');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user520', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group2', class: Group::class));
    };

    yield 'userGroup8' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup8');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup9' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup9');
        $userGroup->setUser(user: $fixtures->getReference(name: 'userKiroule', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup10' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup10');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup14' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup14');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user8', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup15' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup15');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user9', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup16' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup16');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user10', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup17' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup17');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user11', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup18' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup18');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user12', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup19' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup19');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup21' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup21');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user13', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    yield 'userGroup22' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup22');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user14', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
    };

    foreach (range(start: 23, end: 140) as $i) {
        yield 'userGroup' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $userGroup = new UserGroup();

            yield $userGroup;
            $userGroup->setId(id: 'userGroup' . $i);
            $userGroup->setUser(user: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $userGroup->setGroup(group: $fixtures->getReference(name: 'group3', class: Group::class));
        };
    }

    yield 'userGroup11' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup11');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group4', class: Group::class));
    };

    yield 'userGroup12' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup12');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group6', class: Group::class));
    };

    yield 'userGroup20' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup20');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group6', class: Group::class));
    };

    yield 'userGroup200' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup200');
        $userGroup->setUser(user: $fixtures->getReference(name: 'userKiroule', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group7', class: Group::class));
    };

    yield 'userGroup201' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup201');
        $userGroup->setUser(user: $fixtures->getReference(name: 'user504', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group8', class: Group::class));
    };

    yield 'userGroup202' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroup202');
        $userGroup->setUser(user: $fixtures->getReference(name: 'duplicatesUserConnectedFranceConnect', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'group8', class: Group::class));
    };

    yield 'userGroupEmailing1' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroupEmailing1');
        $userGroup->setUser(user: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'groupEmailing', class: Group::class));
    };

    yield 'userGroupEmailing2' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroupEmailing2');
        $userGroup->setUser(user: $fixtures->getReference(name: 'emailingUser1', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'groupEmailing', class: Group::class));
    };

    yield 'userGroupEmailing3' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroupEmailing3');
        $userGroup->setUser(user: $fixtures->getReference(name: 'emailingUser2', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'groupEmailing', class: Group::class));
    };

    yield 'userGroupEmailing4' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroupEmailing4');
        $userGroup->setUser(user: $fixtures->getReference(name: 'emailingUser3', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'groupEmailing', class: Group::class));
    };

    yield 'userGroupEmailing5' => static function (PlatformFixtures $fixtures): Generator {
        $userGroup = new UserGroup();

        yield $userGroup;
        $userGroup->setId(id: 'userGroupEmailing5');
        $userGroup->setUser(user: $fixtures->getReference(name: 'emailingUser4', class: User::class));
        $userGroup->setGroup(group: $fixtures->getReference(name: 'groupEmailing', class: Group::class));
    };
})();
