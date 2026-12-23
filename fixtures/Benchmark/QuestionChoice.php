<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;

return (static function (): Generator {
    yield 'questionchoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice1');
        $questionChoice->setTitle(title: 'Choix 1');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setDescription(description: 'Description');
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
    };

    yield 'questionchoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice2');
        $questionChoice->setTitle(title: 'Choix 2');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setDescription(description: 'Description');
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
    };

    yield 'questionchoice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice3');
        $questionChoice->setTitle(title: 'Choix 3');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setDescription(description: 'Description');
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
    };

    yield 'questionchoice4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice4');
        $questionChoice->setTitle(title: 'Choix 4');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setDescription(description: 'Description');
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
    };
})();
