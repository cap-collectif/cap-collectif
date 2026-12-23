<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Answer;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'answer1' => static function (PlatformFixtures $fixtures): Generator {
        $answer = new Answer();

        yield $answer;
        $answer->setTitle(title: 'Réponse du gouvernement');
        $answer->setBody(body: '<p>os. Facere non enim nisi eum et dolorem</p>');
        $answer->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
    };

    yield 'answer2' => static function (PlatformFixtures $fixtures): Generator {
        $answer = new Answer();

        yield $answer;
        $answer->setTitle(title: 'Réponse du gouvernement à la modification');
        $answer->setBody(body: '<p>os. Facere non enim nisi eum et dolorem</p>');
        $answer->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
    };
})();
