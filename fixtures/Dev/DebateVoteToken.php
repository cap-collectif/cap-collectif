<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateVoteToken;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'debateVoteToken1' => static function (PlatformFixtures $fixtures): Generator {
        $debateVoteToken = new DebateVoteToken(user: $fixtures->getReference(name: 'user1', class: User::class), debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class), token: 'debateVoteToken1');

        yield $debateVoteToken;
    };

    yield 'debateVoteTokenAlreadyVoted' => static function (PlatformFixtures $fixtures): Generator {
        $debateVoteToken = new DebateVoteToken(user: $fixtures->getReference(name: 'userIan', class: User::class), debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class), token: 'debateVoteTokenAlreadyVoted');

        yield $debateVoteToken;
    };

    yield 'debateVoteTokenAlreadyUsed' => static function (PlatformFixtures $fixtures): Generator {
        $debateVoteToken = new DebateVoteToken(user: $fixtures->getReference(name: 'userMickael', class: User::class), debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class), token: 'debateVoteTokenAlreadyUsed');

        yield $debateVoteToken;
        $debateVoteToken->setConsumptionDate(consumptionDate: new DateTime(datetime: '2021-04-01 00:00:00'));
    };
})();
