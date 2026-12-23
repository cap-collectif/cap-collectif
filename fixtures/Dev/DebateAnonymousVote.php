<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousVote;
use Capco\AppBundle\Enum\ForOrAgainstType;

return (static function (): Generator {
    yield 'DebateAnonymousVoteFor1' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousVote = new DebateAnonymousVote();

        yield $debateAnonymousVote;
        $debateAnonymousVote->setId(id: 'debateAnonymousVoteFor1');
        $debateAnonymousVote->setIpAddress(ipAddress: '1.1.1.1');
        $debateAnonymousVote->setType(type: ForOrAgainstType::FOR);
        $debateAnonymousVote->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 00:00:00'));
        $debateAnonymousVote->setToken(token: 'jesuisunsupertokengenshinimpact1');
    };

    yield 'DebateAnonymousVoteFor2' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousVote = new DebateAnonymousVote();

        yield $debateAnonymousVote;
        $debateAnonymousVote->setId(id: 'debateAnonymousVoteFor2');
        $debateAnonymousVote->setIpAddress(ipAddress: '1.1.1.1');
        $debateAnonymousVote->setType(type: ForOrAgainstType::FOR);
        $debateAnonymousVote->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 00:00:00'));
        $debateAnonymousVote->setToken(token: 'jesuisunsupertokengenshinimpact2');
    };

    yield 'DebateAnonymousVoteAgainst1' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousVote = new DebateAnonymousVote();

        yield $debateAnonymousVote;
        $debateAnonymousVote->setId(id: 'debateAnonymousVoteAgainst1');
        $debateAnonymousVote->setIpAddress(ipAddress: '1.1.1.1');
        $debateAnonymousVote->setType(type: ForOrAgainstType::AGAINST);
        $debateAnonymousVote->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 00:00:00'));
        $debateAnonymousVote->setToken(token: 'jesuisunsupertokengenshinimpact1');
    };

    yield 'DebateAnonymousVoteAgainst2' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousVote = new DebateAnonymousVote();

        yield $debateAnonymousVote;
        $debateAnonymousVote->setId(id: 'debateAnonymousVoteAgainst2');
        $debateAnonymousVote->setIpAddress(ipAddress: '3.3.3.3');
        $debateAnonymousVote->setType(type: ForOrAgainstType::AGAINST);
        $debateAnonymousVote->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 00:00:00'));
        $debateAnonymousVote->setToken(token: 'debateAnonymousVoteToken13003');
        $debateAnonymousVote->setWidgetOriginUrl(url: 'www.figaro.fr');
    };

    yield 'DebateAnonymousVoteFor3' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousVote = new DebateAnonymousVote();

        yield $debateAnonymousVote;
        $debateAnonymousVote->setId(id: 'debateAnonymousVoteFor3');
        $debateAnonymousVote->setIpAddress(ipAddress: '4.4.4.4');
        $debateAnonymousVote->setType(type: ForOrAgainstType::FOR);
        $debateAnonymousVote->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 00:00:00'));
        $debateAnonymousVote->setToken(token: 'debateAnonymousVoteToken13004');
        $debateAnonymousVote->setWidgetOriginUrl(url: 'www.liberation.fr');
    };

    yield 'davEmailingVoteFor1' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousVote = new DebateAnonymousVote();

        yield $debateAnonymousVote;
        $debateAnonymousVote->setId(id: 'davEmailingVoteFor1');
        $debateAnonymousVote->setIpAddress(ipAddress: '1.1.1.1');
        $debateAnonymousVote->setType(type: ForOrAgainstType::FOR);
        $debateAnonymousVote->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-09 00:00:00'));
        $debateAnonymousVote->setToken(token: 'dav_fake_token_for_1');
    };

    yield 'davEmailingVoteFor2' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousVote = new DebateAnonymousVote();

        yield $debateAnonymousVote;
        $debateAnonymousVote->setId(id: 'davEmailingVoteFor2');
        $debateAnonymousVote->setIpAddress(ipAddress: '2.2.2.2');
        $debateAnonymousVote->setType(type: ForOrAgainstType::FOR);
        $debateAnonymousVote->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-09 00:00:00'));
        $debateAnonymousVote->setToken(token: 'dav_fake_token_for_2');
    };

    yield 'davEmailingVoteAgainst' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousVote = new DebateAnonymousVote();

        yield $debateAnonymousVote;
        $debateAnonymousVote->setId(id: 'davEmailingVoteAgainst');
        $debateAnonymousVote->setIpAddress(ipAddress: '3.3.3.3');
        $debateAnonymousVote->setType(type: ForOrAgainstType::AGAINST);
        $debateAnonymousVote->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-09 00:00:00'));
        $debateAnonymousVote->setToken(token: 'dav_fake_token_against');
    };
})();
