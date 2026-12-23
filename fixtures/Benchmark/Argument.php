<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Opinion;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 200) as $i) {
        yield 'argument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $argument = new Argument();

            yield $argument;
            $argument->setId(id: 'argument' . $i);
            $argument->setOpinion(opinion: $fixtures->getReference(name: 'opinion4', class: Opinion::class));
            $argument->setType(type: $fixtures->faker->numberBetween(int1: 0, int2: 1));
            $argument->setAuthor(author: $fixtures->getReference(name: 'voter' . $fixtures->faker->numberBetween(int1: 1, int2: 5), class: User::class));
            $argument->setBody(body: $fixtures->faker->text(300));
            $argument->setPublishedAt(publishedAt: $fixtures->faker->dateTime());
        };
    }
})();
