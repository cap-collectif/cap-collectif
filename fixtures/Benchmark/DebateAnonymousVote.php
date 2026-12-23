<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousVote;
use Capco\AppBundle\Enum\ForOrAgainstType;

return (static function (): Generator {
    foreach (range(start: 1, end: 15000) as $i) {
        yield 'debateAnonymousVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateAnonymousVote = new DebateAnonymousVote();

            yield $debateAnonymousVote;
            $debateAnonymousVote->setId(id: ('debateAnonymousVoteFor' . $i));
            $debateAnonymousVote->setIpAddress(ipAddress: '1.1.1.1');
            $debateAnonymousVote->setType(type: ForOrAgainstType::FOR);
            $debateAnonymousVote->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
            $debateAnonymousVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 00:00:00'));
            $debateAnonymousVote->setToken(token: 'jesuisunsupertoken' . $i);
        };
    }
})();
