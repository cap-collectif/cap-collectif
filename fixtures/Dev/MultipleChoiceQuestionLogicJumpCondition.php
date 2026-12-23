<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\MultipleChoiceQuestionLogicJumpCondition;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;

return (static function (): Generator {
    yield 'ljconditionHapGood' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionHapGood');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIsHapGood', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceHapBonNon', class: QuestionChoice::class));
    };

    yield 'ljconditionNoel' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionNoel');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoel', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceNoel', class: QuestionChoice::class));
    };

    yield 'ljconditionFleuveHap' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionFleuveHap');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoel', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceHap', class: QuestionChoice::class));
    };

    yield 'ljconditionFleuveHapLg1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionFleuveHapLg1');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoel', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceHap', class: QuestionChoice::class));
    };

    yield 'ljconditionFleuveGange' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionFleuveGange');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 2);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceLeGange', class: QuestionChoice::class));
    };

    yield 'ljconditionMarvel' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionMarvel');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceMarvelOrDcMarvel', class: QuestionChoice::class));
    };

    yield 'ljconditionDc' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionDc');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceMarvelOrDcDc', class: QuestionChoice::class));
    };

    yield 'ljconditionRadio' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionRadio');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionRadio', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'ljQuestionChoiceIsARadio', class: QuestionChoice::class));
    };

    yield 'ljconditionSelect' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionSelect');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS_NOT');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionSelect', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'ljQuestionChoiceIsASelect', class: QuestionChoice::class));
    };

    yield 'ljconditionButton' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionButton');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionButton', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'ljQuestionChoiceIsntAButton', class: QuestionChoice::class));
    };

    yield 'ljconditionCheckbox' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionCheckbox');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS_NOT');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionCheckbox', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'ljQuestionChoiceIsntACheckbox', class: QuestionChoice::class));
    };

    yield 'ljconditionHapGoodProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionHapGoodProposalForm15');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIsHapGoodProposalForm15', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'qChoiceHapBonNonProposalForm15', class: QuestionChoice::class));
    };

    yield 'ljconditionNoelProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionNoelProposalForm15');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoelProposalForm15', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceNoelProposalForm15', class: QuestionChoice::class));
    };

    yield 'ljconditionFleuveHapProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionFleuveHapProposalForm15');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoelProposalForm15', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceHapProposalForm15', class: QuestionChoice::class));
    };

    yield 'ljconditionFleuveGangeProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionFleuveGangeProposalForm15');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 2);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceLeGangeProposalForm15', class: QuestionChoice::class));
    };

    yield 'ljconditionMarvelProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionMarvelProposalForm15');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'qChoiceMarvelOrDcMarvelPForm15', class: QuestionChoice::class));
    };

    yield 'ljconditionDcProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljconditionDcProposalForm15');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'qChoiceMarvelOrDcDcProposalForm15', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocal' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocal');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceIdf1', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectGrand' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectGrand');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionchoiceIdf2', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocalAssociation' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocalAssociation');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'idfProjetLocal1ChoiceAssociation', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocalAssociationSiret' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocalAssociationSiret');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'idfProjetLocalAssociation1Choice1', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocalAssociationWithoutSiret' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocalAssociationNoSiret');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'idfProjetLocalAssociation1Choice2', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocalAssociationRna' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocalAssociationRna');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfPLocalAssocWithoutSiret1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'idfProjetLocalAssocWithoutSiret1Yes', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocalAssocWithoutRna' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocalAssociationNoRna');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfPLocalAssocWithoutSiret1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'idfProjetLocalAssocWithoutSiret1No', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocalEntreprise' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocalEntreprise');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'idfProjetLocal1ChoiceEntreprise', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocalOrgPublic' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocalOrgPublic');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'idfProjetLocal1ChoiceOrgPub', class: QuestionChoice::class));
    };

    yield 'ljcIdfProjectLocalOrgPriv' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcIdfProjectLocalOrgPriv');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'idfProjetLocal1ChoiceOrgPriv', class: QuestionChoice::class));
    };

    yield 'ljcLogicjumpQ1-1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcLogicjumpQ1-1');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 1);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'questionJump1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionChoiceJumpQuestionR2', class: QuestionChoice::class));
    };

    yield 'ljcLogicjumpQ1-2' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionLogicJumpCondition = new MultipleChoiceQuestionLogicJumpCondition();

        yield $multipleChoiceQuestionLogicJumpCondition;
        $multipleChoiceQuestionLogicJumpCondition->setId(id: 'ljcLogicjumpQ1-2');
        $multipleChoiceQuestionLogicJumpCondition->setPosition(position: 2);
        $multipleChoiceQuestionLogicJumpCondition->setOperator(operator: 'IS');
        $multipleChoiceQuestionLogicJumpCondition->setQuestion(question: $fixtures->getReference(name: 'questionJump1', class: AbstractQuestion::class));
        $multipleChoiceQuestionLogicJumpCondition->setValue(value: $fixtures->getReference(name: 'questionChoiceJumpQuestionR3', class: QuestionChoice::class));
    };
})();
