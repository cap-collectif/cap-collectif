<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Entity\OfficialResponseAuthor;
use Capco\AppBundle\Entity\Proposal;

return (static function (): Generator {
    yield 'officialResponse11' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponse = new OfficialResponse();

        yield $officialResponse;
        $officialResponse->setId(id: 'officialResponse11');
        $officialResponse->setIsPublished(isPublished: true);
        $officialResponse->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 00:00:00'));
        $officialResponse->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 00:00:00'));
        $officialResponse->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-02-01 00:00:00'));
        $officialResponse->addAuthor(officialResponseAuthor: $fixtures->getReference(name: 'officialResponseAuthor1', class: OfficialResponseAuthor::class));
        $officialResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $officialResponse->setBody(body: 'Très bien tout ça je valide');
    };

    yield 'officialResponse17' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponse = new OfficialResponse();

        yield $officialResponse;
        $officialResponse->setId(id: 'officialResponse17');
        $officialResponse->setIsPublished(isPublished: true);
        $officialResponse->setCreatedAt(createdAt: new DateTime(datetime: '2019-01-02 00:00:00'));
        $officialResponse->setPublishedAt(publishedAt: new DateTime(datetime: '2019-01-02 00:00:00'));
        $officialResponse->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-01-02 00:00:00'));
        $officialResponse->addAuthor(officialResponseAuthor: $fixtures->getReference(name: 'officialResponseAuthor2', class: OfficialResponseAuthor::class));
        $officialResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal113', class: Proposal::class));
        $officialResponse->setBody(body: 'En vertu de l\'analyse précedemment réalisée, nous avons décider de soutenir la proposition tant financièrement que moralement.');
    };

    yield 'officialResponse18' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponse = new OfficialResponse();

        yield $officialResponse;
        $officialResponse->setId(id: 'officialResponse18');
        $officialResponse->setIsPublished(isPublished: true);
        $officialResponse->setCreatedAt(createdAt: new DateTime(datetime: '2019-01-02 02:00:00'));
        $officialResponse->setPublishedAt(publishedAt: new DateTime(datetime: '2019-01-02 00:06:00'));
        $officialResponse->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-01-02 00:07:00'));
        $officialResponse->addAuthor(officialResponseAuthor: $fixtures->getReference(name: 'officialResponseAuthor3', class: OfficialResponseAuthor::class));
        $officialResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal115', class: Proposal::class));
        $officialResponse->setBody(body: 'C\'est avec grand regret que nous vous annonçons que la proposition est favorable.');
    };

    yield 'officialResponse19' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponse = new OfficialResponse();

        yield $officialResponse;
        $officialResponse->setId(id: 'officialResponse19');
        $officialResponse->setIsPublished(isPublished: true);
        $officialResponse->setCreatedAt(createdAt: new DateTime(datetime: '2019-01-02 02:02:00'));
        $officialResponse->setPublishedAt(publishedAt: new DateTime(datetime: '2019-01-02 00:04:00'));
        $officialResponse->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-01-02 00:05:00'));
        $officialResponse->addAuthor(officialResponseAuthor: $fixtures->getReference(name: 'officialResponseAuthor4', class: OfficialResponseAuthor::class));
        $officialResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class));
        $officialResponse->setBody(body: 'Je sais pas trop quoi mettre dans le body désolé Spyl, me vire pas stp.');
    };

    yield 'officialResponse20' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponse = new OfficialResponse();

        yield $officialResponse;
        $officialResponse->setId(id: 'officialResponse20');
        $officialResponse->setIsPublished(isPublished: true);
        $officialResponse->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:01:22'));
        $officialResponse->setPublishedAt(publishedAt: new DateTime(datetime: '2020-01-01 00:01:22'));
        $officialResponse->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:01:22'));
        $officialResponse->addAuthor(officialResponseAuthor: $fixtures->getReference(name: 'officialResponseAuthor5', class: OfficialResponseAuthor::class));
        $officialResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $officialResponse->setBody(body: 'Félicitations, cette proposition respecte tous nos critères et peut donc passer au vote.');
    };

    yield 'officialResponse21' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponse = new OfficialResponse();

        yield $officialResponse;
        $officialResponse->setId(id: 'officialResponse21');
        $officialResponse->setIsPublished(isPublished: false);
        $officialResponse->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:01:24'));
        $officialResponse->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:01:24'));
        $officialResponse->addAuthor(officialResponseAuthor: $fixtures->getReference(name: 'officialResponseAuthor6', class: OfficialResponseAuthor::class));
        $officialResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));
        $officialResponse->setBody(body: 'On réfléchit encore !');
    };

    yield 'officialResponse22' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponse = new OfficialResponse();

        yield $officialResponse;
        $officialResponse->setId(id: 'officialResponse22');
        $officialResponse->setIsPublished(isPublished: false);
        $officialResponse->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:01:25'));
        $officialResponse->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:01:25'));
        $authors = [
            $fixtures->getReference(name: 'officialResponseAuthor7', class: OfficialResponseAuthor::class),
            $fixtures->getReference(name: 'officialResponseAuthor8', class: OfficialResponseAuthor::class),
        ];
        foreach ($authors as $author) {
            $officialResponse->addAuthor(officialResponseAuthor: $author);
        }
        $officialResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));
        $officialResponse->setBody(body: 'Déso, on en veut pas');
    };

    yield 'officialResponse23' => static function (PlatformFixtures $fixtures): Generator {
        $officialResponse = new OfficialResponse();

        yield $officialResponse;
        $officialResponse->setId(id: 'officialResponse23');
        $officialResponse->setIsPublished(isPublished: false);
        $officialResponse->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:01:06'));
        $officialResponse->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:01:30'));
        $authors = [
            $fixtures->getReference(name: 'officialResponseAuthor9', class: OfficialResponseAuthor::class),
            $fixtures->getReference(name: 'officialResponseAuthor10', class: OfficialResponseAuthor::class),
        ];
        foreach ($authors as $author) {
            $officialResponse->addAuthor(officialResponseAuthor: $author);
        }
        $officialResponse->setProposal(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class));
        $officialResponse->setBody(body: 'Déso, on en veut pas');
    };
})();
