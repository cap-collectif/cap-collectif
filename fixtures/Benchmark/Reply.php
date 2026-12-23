<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 100) as $i) {
        yield 'reply' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $reply = new Reply();

            yield $reply;
            $reply->setId(id: 'reply' . $i);
            $reply->setAuthor(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
            $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
            $publishedAt = new DateTime(datetime: '2016-03-01');
            $reply->setPublishedAt(publishedAt: $publishedAt);
            $reply->setUndraftAt(undraftAt: $publishedAt);
        };
    }
})();
