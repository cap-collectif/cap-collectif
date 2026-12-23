<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Entity\OfficialResponseAuthor;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'officialResponseAuthor1' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor1');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse11', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor2' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor2');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userSupervisor2', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse17', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor3' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor3');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userSupervisor2', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse18', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor4' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor4');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userSupervisor2', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse19', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor5' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor5');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse20', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor6' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor6');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse21', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor7' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor7');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse22', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor8' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor8');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userMickael', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse22', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor9' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor9');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse23', class: OfficialResponse::class));
    };

    yield 'officialResponseAuthor10' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponseAuthor = new OfficialResponseAuthor();

        yield $officialResponseAuthor;
        $officialResponseAuthor->setId(id: 'officialResponseAuthor10');
        $officialResponseAuthor->setAuthor(author: $fixtures->getReference(name: 'userMickael', class: User::class));
        $officialResponseAuthor->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse23', class: OfficialResponse::class));
    };
})();
