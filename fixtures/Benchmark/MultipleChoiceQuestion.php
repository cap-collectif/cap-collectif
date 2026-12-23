<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestionValidationRule;

return (static function (): Generator {
    yield 'validationRule1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionValidationRule = MultipleChoiceQuestionValidationRule::create(type: 'min', number: 2);

        yield $multipleChoiceQuestionValidationRule;
    };

    yield 'xQuestion1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 1664);
        $multipleChoiceQuestion->setTitle(title: 'Classez vos choix');
        $multipleChoiceQuestion->setSlug(slug: 'classez-vos-choix');
        $multipleChoiceQuestion->setHelpText(helpText: 'Pour chaque valeur, vous pouvez assigner un classement ou glisser-déposer au bon endroit dans la colonne de droite.');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 6);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: true);
        $multipleChoiceQuestion->setValidationRule(validationRule: $fixtures->getReference(name: 'validationRule1', class: MultipleChoiceQuestionValidationRule::class));
    };
})();
