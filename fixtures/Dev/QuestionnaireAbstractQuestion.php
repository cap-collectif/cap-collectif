<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Entity\RegistrationForm;

return (static function (): Generator {
    yield 'qaq1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaq3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaq6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaq7' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire2', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq8' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire3', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq9' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaq10' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestion1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaq11' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestion2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaq12' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setRegistrationForm(registrationForm: $fixtures->getReference(name: 'registrationForm', class: RegistrationForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion6', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq13' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setRegistrationForm(registrationForm: $fixtures->getReference(name: 'registrationForm', class: RegistrationForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion7', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq14' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setRegistrationForm(registrationForm: $fixtures->getReference(name: 'registrationForm', class: RegistrationForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaq15' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion6', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 6);
    };

    yield 'qaq16' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 7);
    };

    yield 'qaq17' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire4', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion8', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq18' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire4', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion9', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq19' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire4', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion8', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaq20' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire5', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion10', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq21' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire4', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion9', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaq22' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire4', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion10', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaq23' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire4', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion11', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 6);
    };

    yield 'qaq24' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire4', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionReactVue', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 7);
    };

    yield 'qaq45' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoel', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq25' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq26' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapGange', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaq27' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapCreation', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaq28' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionIsHapGood', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaq29' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNotGoodHowDareYou', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 6);
    };

    yield 'qaq30' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelFete', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 7);
    };

    yield 'qaq31' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelHatColor', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 8);
    };

    yield 'qaq32' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 9);
    };

    yield 'qaq33' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupermanLike', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 10);
    };

    yield 'qaq34' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcBatmanLike', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 11);
    };

    yield 'qaq35' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupergirlLike', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 12);
    };

    yield 'qaq36' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelIronManLike', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 13);
    };

    yield 'qaq37' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLike', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 14);
    };

    yield 'qaq38' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelThorLike', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 15);
    };

    yield 'qaq39' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionEndConditionel', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 16);
    };

    yield 'qaq40' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps2', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionRadio', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq41' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps2', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionSelect', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq42' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps2', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionButton', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaq43' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps2', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionCheckbox', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaq44' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireWithJumps2', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionRanking', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaq46' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionquestion1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 8);
    };

    yield 'qaq47' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionquestion2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 9);
    };

    yield 'qaq48' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionquestion3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq49' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire2', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion11', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq50' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire2', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion12', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaq51' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform13', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion13', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq52' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform13', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion12', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'proposalForm15Qaq1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoelProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'proposalForm15Qaq2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'proposalForm15Qaq3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapGangeProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'proposalForm15Qaq4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapCreationProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 6);
    };

    yield 'proposalForm15Qaq5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionIsHapGoodProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 7);
    };

    yield 'proposalForm15Qaq6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNotGoodProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 8);
    };

    yield 'proposalForm15Qaq7' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelFeteProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 9);
    };

    yield 'proposalForm15Qaq8' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelHatColorProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 10);
    };

    yield 'proposalForm15Qaq9' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 11);
    };

    yield 'proposalForm15Qaq10' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupermanLikePForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 12);
    };

    yield 'proposalForm15Qaq11' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcBatmanLikeProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 13);
    };

    yield 'proposalForm15Qaq12' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupergirlLikePF15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 14);
    };

    yield 'proposalForm15Qaq13' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelIronManLikeProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 15);
    };

    yield 'proposalForm15Qaq14' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLikePF15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 16);
    };

    yield 'proposalForm15Qaq15' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelThorLikePF15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 17);
    };

    yield 'proposalForm15Qaq16' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionEndConditionProposalForm15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 18);
    };

    yield 'qaq53' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire10', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion14', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq54' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire10', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion13', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq55' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform2', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion15', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq56' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform2', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion16', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaq57' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform2', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestion3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaq58' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform2', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestion4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaq59' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire5', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq60' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireLotChoices', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionWithLotOfChoices', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaq61' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire11', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion17', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq62' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire11', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion17', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaqIdf0' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionIdf1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaqIdfGrandProject' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionIdfGrandProjet', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaqIdfGrandProjectInfo1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionIdfInfoGrandProjet', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaqIdfGrandProjectInfo2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfGrandProjectInfo1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaqIdfGrandProjectInfo3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfGrandProjectInfo2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 6);
    };

    yield 'qaqIdfGrandProjectInfo4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfGrandProjectInfo3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 7);
    };

    yield 'qaqIdfGrandProjectInfo5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfGrandProjectInfo4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 8);
    };

    yield 'qaqIdfGrandProjectPorteur1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionIdfPorteurGrandProjet', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 9);
    };

    yield 'qaqIdfGrandProjectPorteur2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfGrandProjectPorteur1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 10);
    };

    yield 'qaqIdfGrandProjectPorteur3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandProjet1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 11);
    };

    yield 'qaqIdfGrandProjectPorteur4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sQuestionIdfGrandProjectPorteur2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 12);
    };

    yield 'qaqIdfProjectLocal' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionIdfProjectLocal', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 19);
    };

    yield 'qaqIdfProjectLocalInfo1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionIdfInfoProjectLocal', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 20);
    };

    yield 'qaqIdfProjectLocalInfo2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 21);
    };

    yield 'qaqIdfProjectLocalInfo3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 22);
    };

    yield 'qaqIdfProjectLocalInfo4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 23);
    };

    yield 'qaqIdfProjectLocalInfo5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 24);
    };

    yield 'qaqIdfProjectLocalInfo6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 25);
    };

    yield 'qaqIdfProjectLocalInfo7' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocal1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 26);
    };

    yield 'qaqIdfProjectLocalInfo8' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalInfo6', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 27);
    };

    yield 'qaqIdfProjectLocalPorteur1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionIdfPorteurProjectLocal', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 29);
    };

    yield 'qaqIdfProjectLocalPorteur2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 30);
    };

    yield 'qaqIdfProjectLocalPorteur3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 31);
    };

    yield 'qaqIdfProjectLocalPorteur4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 32);
    };

    yield 'qaqIdfProjectLocalPorteur5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 33);
    };

    yield 'qaqIdfProjectLocalPorteur6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 34);
    };

    yield 'qaqIdfProjectLocalPorteur7' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 35);
    };

    yield 'qaqIdfProjectLocalPorteur8' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 36);
    };

    yield 'qaqIdfProjectLocalPorteur9' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 37);
    };

    yield 'qaqIdfProjectLocalPorteur10' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 38);
    };

    yield 'qaqIdfProjectLocalPorteur11' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 39);
    };

    yield 'qaqIdfProjectLocalPorteur12' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 40);
    };

    yield 'qaqIdfProjectLocalPorteur13' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationSiret5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 41);
    };

    yield 'qaqIdfProjectLocalPorteur18' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfPLocalAssocWithoutSiret1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 42);
    };

    yield 'qaqIdfProjectLocalPorteur19' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 43);
    };

    yield 'qaqIdfProjectLocalPorteur20' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 44);
    };

    yield 'qaqIdfProjectLocalPorteur21' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 45);
    };

    yield 'qaqIdfProjectLocalPorteur22' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 46);
    };

    yield 'qaqIdfProjectLocalPorteur23' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 47);
    };

    yield 'qaqIdfProjectLocalPorteur24' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 48);
    };

    yield 'qaqIdfProjectLocalPorteur25' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 49);
    };

    yield 'qaqIdfProjectLocalPorteur26' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 50);
    };

    yield 'qaqIdfProjectLocalPorteur27' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 51);
    };

    yield 'qaqIdfProjectLocalPorteur28' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationRna5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 52);
    };

    yield 'qaqIdfProjectLocalPorteur29' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationNoRna1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 53);
    };

    yield 'qaqIdfProjectLocalPorteur30' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationNoRna2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 54);
    };

    yield 'qaqIdfProjectLocalPorteur31' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationNoRna3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 55);
    };

    yield 'qaqIdfProjectLocalPorteur32' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationNoRna4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 56);
    };

    yield 'qaqIdfProjectLocalPorteur33' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationNoRna1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 57);
    };

    yield 'qaqIdfProjectLocalPorteur34' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalAssociationNoRna2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 58);
    };

    yield 'qaqIdfProjectLocalPorteur36' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 59);
    };

    yield 'qaqIdfProjectLocalPorteur37' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 60);
    };

    yield 'qaqIdfProjectLocalPorteur38' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 61);
    };

    yield 'qaqIdfProjectLocalPorteur39' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 62);
    };

    yield 'qaqIdfProjectLocalPorteur40' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 63);
    };

    yield 'qaqIdfProjectLocalPorteur41' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 64);
    };

    yield 'qaqIdfProjectLocalPorteur42' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 65);
    };

    yield 'qaqIdfProjectLocalPorteur43' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 66);
    };

    yield 'qaqIdfProjectLocalPorteur44' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise6', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 67);
    };

    yield 'qaqIdfProjectLocalPorteur45' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 68);
    };

    yield 'qaqIdfProjectLocalPorteur46' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 69);
    };

    yield 'qaqIdfProjectLocalPorteur47' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalEntreprise6', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 70);
    };

    yield 'qaqIdfProjectLocalPorteur48' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 71);
    };

    yield 'qaqIdfProjectLocalPorteur49' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 72);
    };

    yield 'qaqIdfProjectLocalPorteur50' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 73);
    };

    yield 'qaqIdfProjectLocalPorteur51' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 74);
    };

    yield 'qaqIdfProjectLocalPorteur55' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 75);
    };

    yield 'qaqIdfProjectLocalPorteur56' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalOrgPub1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 76);
    };

    yield 'qaqIdfProjectLocalPorteur57' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfProjetLocalOrgPub2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 77);
    };

    yield 'qaqEvalIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionEvalIdf1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqEvalIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaqEvalIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'sectionEvalIdf2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaqEvalIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaqEvalIdf5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaqEvalIdf6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 6);
    };

    yield 'qaqEvalIdf7' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 7);
    };

    yield 'qaqEvalIdf8' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 8);
    };

    yield 'qaqEvalIdf9' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 9);
    };

    yield 'qaqEvalIdf10' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 10);
    };

    yield 'qaqEvalIdf11' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval7', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 12);
    };

    yield 'qaqEvalIdf12' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval8', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 13);
    };

    yield 'qaqEvalIdf13' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfQuestionnaireEvaluation', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 14);
    };

    yield 'qaq64' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVoteClassement', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestion18', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq65' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireExport', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaq66' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 10);
    };

    yield 'qaq67' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestion18', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 11);
    };

    yield 'qaqFood1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireFood', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionFood1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqFood2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireFood', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionFood2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaqFood3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireFood', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionFood3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaqFood4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireFood', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simplequestionFood4', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaqFood5' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireFood', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodGrape', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 5);
    };

    yield 'qaqFood6' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireFood', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodMcdoBk', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 6);
    };

    yield 'qaqFood7' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireFood', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodNoIdea', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 7);
    };

    yield 'qaqFood8' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireFood', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodApple', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 8);
    };

    yield 'qaqBP3Idf0' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionBP3Idf1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqBP3Idf1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionBP3Idf2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaqBP3Idf2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionBP3Idf3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaqProjectOwnerFood1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireProjectWithOwner', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodGrape', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqProjectOwnerFood2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireProjectWithOwner', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodMcdoBk', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaqProjectOwnerFood3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireProjectWithOwner', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodNoIdea', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaqProjectOwnerFood4' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireProjectWithOwner', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodApple', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 4);
    };

    yield 'qaqQuestionnaireConditionRequise1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'qAvecDesConditionsRequises', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'xQuestionConditionRequise1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqQuestionnaireConditionRequise2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'qAvecDesConditionsRequises', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionQuestionnaireConditionRequise', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaqProjectWithAnonymousQuestionnaire1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireAnonymous', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionAnonymousQuestionnaire', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqProjectOwnerWithAnonQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireProjectOwnerAnonymous', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionOwnerAnonymousQuestionnaire', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqJumps1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'questionJump1', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };

    yield 'qaqJumps2' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'questionJump2', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 2);
    };

    yield 'qaqJumps3' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireJumps', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'questionJump3', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 3);
    };

    yield 'qaqEmailingCampaign' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireAbstractQuestion = new QuestionnaireAbstractQuestion();

        yield $questionnaireAbstractQuestion;
        $questionnaireAbstractQuestion->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEmailingCampaign', class: Questionnaire::class));
        $questionnaireAbstractQuestion->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionEmailingCampaign', class: AbstractQuestion::class));
        $questionnaireAbstractQuestion->setPosition(position: 1);
    };
})();
