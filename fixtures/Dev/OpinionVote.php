<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'opinionVote1' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 1);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion3', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:00'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:00'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:00'));
    };

    yield 'opinionVote2' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 2);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionVote->setValue(value: -1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:01'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:01'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:01'));
    };

    yield 'opinionVote3' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 3);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user3', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:02'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:02'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:02'));
    };

    yield 'opinionVote4' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 4);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:03'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:03'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:03'));
    };

    yield 'opinionVote5' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 5);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion57', class: Opinion::class));
        $opinionVote->setValue(value: 0);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:04'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:04'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:04'));
    };

    foreach (range(start: 6, end: 50) as $i) {
        yield 'opinionVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinionVote = new OpinionVote();

            yield $opinionVote;
            $opinionVote->setId(id: $i);
            $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion59', class: Opinion::class));
            $opinionVote->setValue(value: 1);
            $opinionVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $opinionVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-03-01 00:00:05'))->modify(modifier: "+ {$i} minutes"));
            $opinionVote->setCreatedAt(createdAt: (new DateTime(datetime: '2015-03-01 00:00:05'))->modify(modifier: "+ {$i} minutes"));
            $opinionVote->setUpdatedAt(updatedAt: (new DateTime(datetime: '2016-03-01 00:00:05'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    yield 'opinionVote51' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 51);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion59', class: Opinion::class));
        $opinionVote->setValue(value: 0);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:06'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:06'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:06'));
    };

    foreach (range(start: 52, end: 80) as $i) {
        yield 'opinionVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinionVote = new OpinionVote();

            yield $opinionVote;
            $opinionVote->setId(id: $i);
            $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion69', class: Opinion::class));
            $opinionVote->setValue(value: -1);
            $opinionVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $opinionVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-03-01 00:00:07'))->modify(modifier: "+ {$i} minutes"));
            $opinionVote->setCreatedAt(createdAt: (new DateTime(datetime: '2015-03-01 00:00:07'))->modify(modifier: "+ {$i} minutes"));
            $opinionVote->setUpdatedAt(updatedAt: (new DateTime(datetime: '2016-03-01 00:00:07'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    yield 'opinionVote81' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 81);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion1', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:08'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:08'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:08'));
    };

    yield 'opinionVote82' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 82);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion102', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:09'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:09'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:09'));
    };

    yield 'opinionVote83' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 83);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion104', class: Opinion::class));
        $opinionVote->setValue(value: -1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:10'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:10'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01 00:00:10'));
    };

    yield 'opinionVote84' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 84);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationFirstInFirstSection83', class: Opinion::class));
        $opinionVote->setValue(value: -1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 02:00:00'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 02:00:00'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-01 02:00:00'));
    };

    yield 'opinionVote85' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 85);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationFirstInFirstSection83', class: Opinion::class));
        $opinionVote->setValue(value: 0);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 03:00:00'));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 03:00:00'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-01 03:00:00'));
    };

    yield 'opinionVote86' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 86);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationFirstInFirstSection83', class: Opinion::class));
        $opinionVote->setValue(value: 0);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 04:00:00'));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 04:00:00'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-01 04:00:00'));
    };

    yield 'opinionVote87' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 87);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationFirstInFirstSection83', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 05:00:00'));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 05:00:00'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-01 05:00:00'));
    };

    yield 'opinionVote88' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 88);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion116', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-01 05:00:01'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-01 05:00:01'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-01 05:00:01'));
    };

    yield 'opinionVote89' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 89);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion117', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-02 05:00:02'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-02 05:00:02'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-02 05:00:02'));
    };

    yield 'opinionVote90' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 90);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion117', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-03 05:00:03'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-03 05:00:03'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-03 05:00:03'));
    };

    yield 'opinionVote91' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 91);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinion109', class: Opinion::class));
        $opinionVote->setValue(value: -1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $opinionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2019-03-03 05:00:04'));
        $opinionVote->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-03 05:00:04'));
        $opinionVote->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-03 05:00:04'));
    };

    yield 'ovEmailing1' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 92);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionEmailing1', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'emailingUser13', class: User::class));
        $publishedAt = new DateTime(datetime: '2025-07-25 00:00:00');
        $opinionVote->setPublishedAt(publishedAt: $publishedAt);
        $opinionVote->setCreatedAt(createdAt: $publishedAt);
        $opinionVote->setUpdatedAt(updatedAt: $publishedAt);
    };

    yield 'ovEmailing2' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 93);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionEmailing1', class: Opinion::class));
        $opinionVote->setValue(value: -1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'emailingUser16', class: User::class));
        $publishedAt = new DateTime(datetime: '2025-07-25 00:00:00');
        $opinionVote->setPublishedAt(publishedAt: $publishedAt);
        $opinionVote->setCreatedAt(createdAt: $publishedAt);
        $opinionVote->setUpdatedAt(updatedAt: $publishedAt);
    };

    yield 'ovEmailing3' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 94);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionEmailing1', class: Opinion::class));
        $opinionVote->setValue(value: 0);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'emailingUser14', class: User::class));
        $publishedAt = new DateTime(datetime: '2025-07-25 00:00:00');
        $opinionVote->setPublishedAt(publishedAt: $publishedAt);
        $opinionVote->setCreatedAt(createdAt: $publishedAt);
        $opinionVote->setUpdatedAt(updatedAt: $publishedAt);
    };

    yield 'opinionVote95' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 95);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultExportProposal1', class: Opinion::class));
        $opinionVote->setValue(value: 1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $publishedAt = new DateTime(datetime: '2020-04-02 01:00:00');
        $opinionVote->setPublishedAt(publishedAt: $publishedAt);
        $opinionVote->setCreatedAt(createdAt: $publishedAt);
        $opinionVote->setUpdatedAt(updatedAt: $publishedAt);
    };

    yield 'opinionVote96' => static function (PlatformFixtures $fixtures): Generator {
        $opinionVote = new OpinionVote();

        yield $opinionVote;
        $opinionVote->setId(id: 96);
        $opinionVote->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultExportNew', class: Opinion::class));
        $opinionVote->setValue(value: -1);
        $opinionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $publishedAt = new DateTime(datetime: '2020-04-03 01:00:00');
        $opinionVote->setPublishedAt(publishedAt: $publishedAt);
        $opinionVote->setCreatedAt(createdAt: $publishedAt);
        $opinionVote->setUpdatedAt(updatedAt: $publishedAt);
    };
})();
