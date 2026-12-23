<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;

return (static function (): Generator {
    yield 'debateCannabis' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateCannabis');
    };

    yield 'debateOculusQuest' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateOculusQuest');
    };

    yield 'debateConfinement' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateConfinement');
    };

    yield 'debateWysiwyg' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateWysiwyg');
    };

    yield 'debateMulti1' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateMuti1');
    };

    yield 'debateMulti2' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateMulti2');
    };

    yield 'debateProjectAdmin' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateProjectAdmin');
    };

    yield 'debateOpenWithoutVote' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateOpenWithoutVote');
    };

    yield 'debateEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $debate = new Debate();

        yield $debate;
        $debate->setId(id: 'debateEmailing');
    };
})();
