<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;

return (static function (): Generator {
    foreach (range(start: 1, end: 100) as $i) {
        yield 'response' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $valueResponse = new ValueResponse();

            yield $valueResponse;
            $valueResponse->setId(id: 'valueResponse' . $i);
            $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
            $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply' . $i, class: Reply::class));
            $valueResponse->setValue(value: ['labels' => ['Occitanie-Pays Catalan', 'Occitanie', 'Pyrénées-Méditérranée', 'Languedoc-Pyrénées', 'Languedoc']]);
        };
    }
})();
