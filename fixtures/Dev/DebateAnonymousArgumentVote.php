<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgumentVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'debateAnonymousArgumentVote1' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousArgumentVote = new DebateAnonymousArgumentVote();

        yield $debateAnonymousArgumentVote;
        $debateAnonymousArgumentVote->setId(id: 12801);
        $debateAnonymousArgumentVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $debateAnonymousArgumentVote->setIpAddress(ipAddress: '1.1.1.1');
        $debateAnonymousArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'DebateAnonymousArgumentFor1', class: DebateAnonymousArgument::class));
        $publishedAt = new DateTime(datetime: '2021-05-02 00:00:00');
        $debateAnonymousArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateAnonymousArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'daavEmailingAgainst' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousArgumentVote = new DebateAnonymousArgumentVote();

        yield $debateAnonymousArgumentVote;
        $debateAnonymousArgumentVote->setId(id: 12802);
        $debateAnonymousArgumentVote->setUser(author: $fixtures->getReference(name: 'emailingUser1', class: User::class));
        $debateAnonymousArgumentVote->setIpAddress(ipAddress: '19.19.19.19');
        $debateAnonymousArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'daaEmailingFor', class: DebateAnonymousArgument::class));
        $publishedAt = new DateTime(datetime: '2025-08-06 00:00:00');
        $debateAnonymousArgumentVote->setPublishedAt(publishedAt: $publishedAt);
        $debateAnonymousArgumentVote->setCreatedAt(createdAt: $publishedAt);
    };
})();
