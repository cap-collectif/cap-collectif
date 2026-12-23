<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'mailingListWithoutProject' => static function (PlatformFixtures $fixtures): Generator {
        $mailingList = new MailingList();

        yield $mailingList;
        $mailingList->setId(id: 'mailingListWithoutProject');
        $mailingList->setName(name: 'Les gens qui pèsent dans le capco-game');
        $mailingList->setIsDeletable(isDeletable: false);
    };

    yield 'mailingListFromCovidProject' => static function (PlatformFixtures $fixtures): Generator {
        $mailingList = new MailingList();

        yield $mailingList;
        $mailingList->setId(id: 'mailignListFromCovidProject');
        $mailingList->setName(name: 'liste Solidarité COVID-19');
        $mailingList->setProject(project: $fixtures->getReference(name: 'projectCorona', class: Project::class));
    };

    yield 'emptyMailingListWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $mailingList = new MailingList();

        yield $mailingList;
        $mailingList->setId(id: 'emptyMailingListWithOwner');
        $mailingList->setName(name: 'J\'avoue je sers à rien');
        $mailingList->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $mailingList->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
    };

    yield 'longMailingList' => static function (PlatformFixtures $fixtures): Generator {
        $mailingList = new MailingList();

        yield $mailingList;
        $mailingList->setId(id: 'longMailingList');
        $mailingList->setName(name: 'Coucou, tu veux voir ma liste ?');
        $mailingList->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $mailingList->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'mailingListOrganization' => static function (PlatformFixtures $fixtures): Generator {
        $mailingList = new MailingList();

        yield $mailingList;
        $mailingList->setId(id: 'mailingListOrganization');
        $mailingList->setName(name: 'Mailing list organization');
        $mailingList->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $mailingList->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
    };

    yield 'mailingListAdmin' => static function (PlatformFixtures $fixtures): Generator {
        $mailingList = new MailingList();

        yield $mailingList;
        $mailingList->setId(id: 'mailingListAdmin');
        $mailingList->setName(name: 'Mailing list admin');
        $mailingList->setOwner(owner: $fixtures->getReference(name: 'user4', class: Owner::class));
        $mailingList->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
    };
})();
