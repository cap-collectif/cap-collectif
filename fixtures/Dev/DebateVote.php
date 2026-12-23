<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'debateCannabisVote1' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13000);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setIpAddress(ipAddress: '224.81.166.189');
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:01:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateCannabisVote2' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13001);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $debateVote->setIpAddress(ipAddress: '30.79.219.230');
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'FOR');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:02:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateCannabisVote3' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13002);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userMickael', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:03:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
        $debateVote->setIpAddress(ipAddress: '142.42.42.42');
        $debateVote->setMailOrigin();
    };

    yield 'debateCannabisVote4' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13003);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userJpec', class: User::class));
        $debateVote->setIpAddress(ipAddress: '11.225.9.235');
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'FOR');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:04:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateCannabisVote5' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13004);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userTheo', class: User::class));
        $debateVote->setIpAddress(ipAddress: '255.235.209.212');
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:05:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateCannabisVote6' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13005);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userOmar', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:06:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateCannabisVote7' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13006);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:07:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateCannabisVote8' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13007);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userVincent', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:08:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
        $debateVote->setWidgetOriginUrl(url: 'www.lemonde.fr');
    };

    yield 'debateCannabisVote9' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13008);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userAgui', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:09:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateCannabisVote10' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13009);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:10:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateCannabisVote11' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 13020);
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $debateVote->setUser(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
        $debateVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 09:11:00'));
    };

    foreach (range(start: 6, end: 200) as $i) {
        yield 'debateConfinementVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateVote = new DebateVote();

            yield $debateVote;
            $debateVote->setId(id: (13300 + $i));
            $debateVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateConfinement', class: Debate::class));
            $debateVote->setType(type: 'AGAINST');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateVote->setPublishedAt(publishedAt: $publishedAt);
            $debateVote->setCreatedAt(createdAt: $publishedAt);
        };
    }

    foreach (range(start: 7, end: 11) as $i) {
        yield 'debateMultiVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateVote = new DebateVote();

            yield $debateVote;
            $debateVote->setId(id: (14000 + $i));
            $debateVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateMulti1', class: Debate::class));
            $debateVote->setType(type: 'AGAINST');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateVote->setPublishedAt(publishedAt: $publishedAt);
            $debateVote->setCreatedAt(createdAt: $publishedAt);
        };
    }

    foreach (range(start: 12, end: 22) as $i) {
        yield 'debateMultiVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateVote = new DebateVote();

            yield $debateVote;
            $debateVote->setId(id: (14500 + $i));
            $debateVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateMulti2', class: Debate::class));
            $debateVote->setType(type: 'FOR');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateVote->setPublishedAt(publishedAt: $publishedAt);
            $debateVote->setCreatedAt(createdAt: $publishedAt);
        };
    }

    yield 'debateProjectAdminVote1' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 14523);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userJpec', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateProjectAdmin', class: Debate::class));
        $debateVote->setType(type: 'FOR');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:04:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateProjectAdminVote2' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 14524);
        $debateVote->setUser(author: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateProjectAdmin', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2015-01-01 09:04:00');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'dvEmailingVoteFor1' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 14525);
        $debateVote->setUser(author: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateVote->setType(type: 'FOR');
        $publishedAt = new DateTime(datetime: '2025-08-08 08:08:08');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'dvEmailingVoteFor2' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 14526);
        $debateVote->setUser(author: $fixtures->getReference(name: 'emailingUser7', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateVote->setType(type: 'FOR');
        $publishedAt = new DateTime(datetime: '2025-08-08 08:08:08');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'dvEmailingVoteFor3' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 14527);
        $debateVote->setUser(author: $fixtures->getReference(name: 'emailingUser10', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateVote->setType(type: 'FOR');
        $publishedAt = new DateTime(datetime: '2025-08-08 08:08:08');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'dvEmailingVoteAgainst1' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 14528);
        $debateVote->setUser(author: $fixtures->getReference(name: 'emailingUser8', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2025-08-08 08:08:08');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'dvEmailingVoteAgains2' => static function (PlatformFixtures $fixtures): Generator {
        $debateVote = new DebateVote();

        yield $debateVote;
        $debateVote->setId(id: 14529);
        $debateVote->setUser(author: $fixtures->getReference(name: 'emailingUser6', class: User::class));
        $debateVote->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateVote->setType(type: 'AGAINST');
        $publishedAt = new DateTime(datetime: '2025-08-08 08:08:08');
        $debateVote->setPublishedAt(publishedAt: $publishedAt);
        $debateVote->setCreatedAt(createdAt: $publishedAt);
    };
})();
