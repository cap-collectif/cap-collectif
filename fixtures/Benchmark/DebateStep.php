<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Steps\DebateStep;

return (static function (): Generator {
    yield 'debateStepCannabis' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: true);
        $debateStep->setId(id: 'debateStepCannabis');
        $debateStep->setTitle(title: 'Pour ou contre la légalisation du Cannabis ?');
        $debateStep->setSlug(slug: 'pour-ou-contre-la-legalisation-du-cannabis');
        $debateStep->setLabel(label: 'Débat');
        $debateStep->setBody(body: null);
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2020-10-01')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2024-10-01')));
    };
})();
