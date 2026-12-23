<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield 'debateVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateVote = new DebateVote();

            yield $debateVote;
            $debateVote->setId(id: (1113300 + $i));
            $debateVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
            $debateVote->setType(type: 'FOR');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateVote->setPublishedAt(publishedAt: $publishedAt);
            $debateVote->setCreatedAt(createdAt: $publishedAt);
        };
    }

    foreach (range(start: 501, end: 1000) as $i) {
        yield 'debateVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateVote = new DebateVote();

            yield $debateVote;
            $debateVote->setId(id: (1213300 + $i));
            $debateVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
            $debateVote->setType(type: 'AGAINST');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateVote->setPublishedAt(publishedAt: $publishedAt);
            $debateVote->setCreatedAt(createdAt: $publishedAt);
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'debateVoteUser' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateVote = new DebateVote();

            yield $debateVote;
            $debateVote->setId(id: (1513300 + $i));
            $debateVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
            $debateVote->setType(type: 'FOR');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateVote->setPublishedAt(publishedAt: $publishedAt);
            $debateVote->setCreatedAt(createdAt: $publishedAt);
        };
    }
})();
