<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArgumentVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield 'debateArgumentVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateArgumentVote = new DebateArgumentVote();

            yield $debateArgumentVote;
            $debateArgumentVote->setId(id: (9113300 + $i));
            $debateArgumentVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $debateArgumentVote->setIpAddress(ipAddress: '1.1.1.1');
            $debateArgumentVote->setDebateArgument(debateArgument: $fixtures->getReference(name: 'debateArgument' . $fixtures->faker->numberBetween(int1: 1, int2: 500), class: DebateArgument::class));
            $publishedAt = new DateTime(datetime: '2015-01-01 00:00:00');
            $debateArgumentVote->setPublishedAt(publishedAt: $publishedAt);
            $debateArgumentVote->setCreatedAt(createdAt: $publishedAt);
        };
    }
})();
