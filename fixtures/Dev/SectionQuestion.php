<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\SectionQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;

return (static function (): Generator {
    foreach (range(start: 1, end: 3) as $i) {
        yield 'sectionquestion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $sectionQuestion = new SectionQuestion();

            yield $sectionQuestion;
            $sectionQuestion->setId(id: (int) ('30' . $i));
            $sectionQuestion->setTitle(title: 'Nouvelle section ' . $i);
            $sectionQuestion->setDescription(description: 'ma super description ' . $i);
            $sectionQuestion->setType(type: 10);
        };
    }

    yield 'sectionIdfGrandProjet' => static function (PlatformFixtures $fixtures): Generator {
        $sectionQuestion = new SectionQuestion();

        yield $sectionQuestion;
        $sectionQuestion->setId(id: 350);
        $sectionQuestion->setTitle(title: 'Grand Projet');
        $sectionQuestion->setType(type: 10);
        $sectionQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'sectionIdfInfoGrandProjet', class: SectionQuestion::class));
    };

    yield 'sectionIdfInfoGrandProjet' => static function (PlatformFixtures $fixtures): Generator {
        $sectionQuestion = new SectionQuestion();

        yield $sectionQuestion;
        $sectionQuestion->setId(id: 304);
        $sectionQuestion->setLevel(level: 1);
        $sectionQuestion->setTitle(title: 'Informations complémentaires sur mon projet');
        $sectionQuestion->setType(type: 10);
        $sectionQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfGrandProjectInfo1', class: SimpleQuestion::class));
    };

    yield 'sectionIdfPorteurGrandProjet' => static function (PlatformFixtures $fixtures): Generator {
        $sectionQuestion = new SectionQuestion();

        yield $sectionQuestion;
        $sectionQuestion->setId(id: 305);
        $sectionQuestion->setLevel(level: 1);
        $sectionQuestion->setTitle(title: 'Informations sur le porteur de projet');
        $sectionQuestion->setType(type: 10);
        $sectionQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfGrandProjectPorteur1', class: SimpleQuestion::class));
    };

    yield 'sectionIdfProjectLocal' => static function (PlatformFixtures $fixtures): Generator {
        $sectionQuestion = new SectionQuestion();

        yield $sectionQuestion;
        $sectionQuestion->setId(id: 351);
        $sectionQuestion->setTitle(title: 'Projet local');
        $sectionQuestion->setType(type: 10);
        $sectionQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'sectionIdfInfoProjectLocal', class: SectionQuestion::class));
    };

    yield 'sectionIdfPorteurProjectLocal' => static function (PlatformFixtures $fixtures): Generator {
        $sectionQuestion = new SectionQuestion();

        yield $sectionQuestion;
        $sectionQuestion->setId(id: 306);
        $sectionQuestion->setTitle(title: 'Informations sur le porteur de projet');
        $sectionQuestion->setType(type: 10);
        $sectionQuestion->setLevel(level: 1);
        $sectionQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: MultipleChoiceQuestion::class));
    };

    yield 'sectionIdfInfoProjectLocal' => static function (PlatformFixtures $fixtures): Generator {
        $sectionQuestion = new SectionQuestion();

        yield $sectionQuestion;
        $sectionQuestion->setId(id: 307);
        $sectionQuestion->setTitle(title: 'Informations complémentaires sur mon projet');
        $sectionQuestion->setType(type: 10);
        $sectionQuestion->setLevel(level: 1);
        $sectionQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo1', class: SimpleQuestion::class));
    };

    yield 'sectionEvalIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $sectionQuestion = new SectionQuestion();

        yield $sectionQuestion;
        $sectionQuestion->setId(id: 308);
        $sectionQuestion->setTitle(title: 'Contrôle d\'éligibilité du candidat et cohérence des documents');
        $sectionQuestion->setType(type: 10);
    };

    yield 'sectionEvalIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $sectionQuestion = new SectionQuestion();

        yield $sectionQuestion;
        $sectionQuestion->setId(id: 309);
        $sectionQuestion->setTitle(title: 'Éligibilité du projet');
        $sectionQuestion->setType(type: 10);
    };
})();
