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
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2060-10-01')));
    };

    yield 'debateStepOculusQuest' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateOculusQuest', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: false);
        $debateStep->setId(id: 'debateStepOculusQuest');
        $debateStep->setTitle(title: 'Une entreprise doit-elle offrir un oculus quest 2 à tous les salariés pour le confinement ?');
        $debateStep->setSlug(slug: 'pour-ou-contre-offrir-un-oculus-quest');
        $debateStep->setLabel(label: 'Débat pas commencé (malheureusement)');
        $debateStep->setBody(body: null);
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2030-10-01')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2031-10-01')));
    };

    yield 'debateStepConfinement' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateConfinement', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: false);
        $debateStep->setId(id: 'debateStepConfinement');
        $debateStep->setTitle(title: 'Pour ou contre le reconfinement ?');
        $debateStep->setSlug(slug: 'pour-ou-contre-le-reconfinement');
        $debateStep->setLabel(label: 'Pour ou contre le reconfinement ?');
        $debateStep->setBody(body: null);
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2020-01-01')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2020-10-01')));
    };

    yield 'debateStepWysiwyg' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateWysiwyg', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: false);
        $debateStep->setId(id: 'debateStepWysiwyg');
        $debateStep->setTitle(title: 'le lait avant les céréales ?');
        $debateStep->setSlug(slug: 'le-lait-avant-les-céréales ?');
        $debateStep->setLabel(label: 'Le lait avant les céréales ? ?');
        $debateStep->setBody(body: null);
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2020-01-01')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2020-10-01')));
        $debateStep->setDebateType(debateType: 'WYSIWYG');
        $debateStep->setDebateContent(debateContent: 'Avant ou après ???');
    };

    yield 'debateStepMulti1' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateMulti1', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: true);
        $debateStep->setId(id: 'debateStepMulti1');
        $debateStep->setTitle(title: 'Pourquoi la vie ?');
        $debateStep->setSlug(slug: 'pourquoi-la-vie');
        $debateStep->setLabel(label: 'Pourquoi la vie ?');
        $debateStep->setBody(body: null);
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2020-01-01')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2020-10-01')));
    };

    yield 'debateStepMulti2' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateMulti2', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: true);
        $debateStep->setId(id: 'debateStepMulti2');
        $debateStep->setTitle(title: 'Pourquoi la mort ?');
        $debateStep->setSlug(slug: 'pourquoi-la-mort');
        $debateStep->setLabel(label: 'Pourquoi la mort ?');
        $debateStep->setBody(body: null);
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2020-01-01')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2020-10-01')));
    };

    yield 'debateStepProjectAdmin' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateProjectAdmin', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: false);
        $debateStep->setId(id: 'debateStepProjectAdmin');
        $debateStep->setTitle(title: 'debat admin projet ?');
        $debateStep->setSlug(slug: 'debat-admin-projet ?');
        $debateStep->setLabel(label: 'debat admin projet');
        $debateStep->setBody(body: null);
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2020-01-01')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2020-10-01')));
        $debateStep->setDebateContent(debateContent: 'hey je suis visible par un admin projet');
    };

    yield 'debateStepOpenWithoutVote' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateOpenWithoutVote', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: false);
        $debateStep->setId(id: 'debateStepOpenWithoutVote');
        $debateStep->setTitle(title: 'Débat ouver sans vote ?');
        $debateStep->setSlug(slug: 'debat-ouvert-sans-vote ?');
        $debateStep->setLabel(label: 'debat open without vote');
        $debateStep->setBody(body: null);
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2022-01-03 12:00:00')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2030-10-01')));
        $debateStep->setDebateContent(debateContent: 'Hey je suis un débat ouvert sans vote');
    };

    yield 'debateStepEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $debateStep = new DebateStep(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));

        yield $debateStep;
        $debateStep->setIsAnonymousParticipationAllowed(isAnonymousParticipationAllowed: true);
        $debateStep->setId(id: 'debateStepEmailing');
        $debateStep->setTitle(title: 'Emailing : pour ou contre ?');
        $debateStep->setSlug(slug: 'emailing-pour-ou-contre');
        $debateStep->setLabel(label: 'Emailing : pour ou contre ?');
        $debateStep->setBody(body: 'Êtes-vous plutôt pour ou contre les emailings ?');
        $debateStep->setStartAt(startAt: (new DateTime(datetime: '2025-07-03 12:00:00')));
        $debateStep->setEndAt(endAt: (new DateTime(datetime: '2025-08-31')));
        $debateStep->setDebateType(debateType: 'FACE_TO_FACE');
        $debateStep->setDebateContent(debateContent: 'Hey je suis là pour avoir votre avis !');
    };
})();
