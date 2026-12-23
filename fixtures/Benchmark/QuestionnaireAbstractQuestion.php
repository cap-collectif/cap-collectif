<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;

return (static function (): Generator {
    yield 'qaq1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setId(id: 1);
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };
})();
