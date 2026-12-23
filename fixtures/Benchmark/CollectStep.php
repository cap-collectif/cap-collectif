<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\CollectStep;

return (static function (): Generator {
    yield 'collectstep1' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectstep1');
        $collectStep->setTitle(title: 'Collecte du grand débat');
        $collectStep->setSlug(slug: 'collecte-du-grand-debat');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: $fixtures->faker->text(1000));
        $collectStep->setStartAt(startAt: $fixtures->faker->dateTimeBetween('-40 days', 'now'));
        $collectStep->setEndAt(endAt: $fixtures->faker->dateTimeBetween('+3 days', '+10 days'));
        $collectStep->setVoteType(voteType: 1);
    };
})();
