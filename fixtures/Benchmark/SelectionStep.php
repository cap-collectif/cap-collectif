<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\SelectionStep;

return (static function (): Generator {
    yield 'selectionstep1' => static function (PlatformFixtures $fixtures): Generator {
        $selectionStep = new SelectionStep();

        yield $selectionStep;
        $selectionStep->setId(id: 'selectionstep1');
        $selectionStep->setTitle(title: 'Sélection');
        $selectionStep->setSlug(slug: 'selection');
        $selectionStep->setLabel(label: 'Sélection');
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->setStartAt(startAt: $fixtures->faker->dateTimeBetween('-40 days', 'now'));
        $selectionStep->setEndAt(endAt: $fixtures->faker->dateTimeBetween('now', '+40 days'));
        $selectionStep->setBody(body: $fixtures->faker->text(1000));
        $selectionStep->setVoteType(voteType: 1);
        $selectionStep->setVotesHelpText(votesHelpText: $fixtures->faker->text(200));
    };
})();
