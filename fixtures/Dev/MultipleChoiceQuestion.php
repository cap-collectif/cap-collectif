<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestionValidationRule;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;

return (static function (): Generator {
    yield 'validationRule1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionValidationRule = MultipleChoiceQuestionValidationRule::create(type: 'equal', number: 3);

        yield $multipleChoiceQuestionValidationRule;
    };

    yield 'validationRule2' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestionValidationRule = MultipleChoiceQuestionValidationRule::create(type: 'min', number: 2);

        yield $multipleChoiceQuestionValidationRule;
    };

    yield 'xQuestion1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 13);
        $multipleChoiceQuestion->setTitle(title: 'Pour quel type d\'épreuve êtes vous prêt à acheter des places ?');
        $multipleChoiceQuestion->setHelpText(helpText: 'Plusieurs choix sont possibles');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 5);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
        $multipleChoiceQuestion->setOtherAllowed(otherAllowed: true);
        $multipleChoiceQuestion->setValidationRule(validationRule: $fixtures->getReference(name: 'validationRule1', class: MultipleChoiceQuestionValidationRule::class));
    };

    yield 'xQuestion2' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 14);
        $multipleChoiceQuestion->setTitle(title: 'Quel est ton athlète favori ?');
        $multipleChoiceQuestion->setHelpText(helpText: 'Un seul choix possible');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 3);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: true);
        $multipleChoiceQuestion->setOtherAllowed(otherAllowed: true);
    };

    yield 'xQuestion3' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 15);
        $multipleChoiceQuestion->setTitle(title: 'Nelson Monfort parle-t-il:');
        $multipleChoiceQuestion->setHelpText(helpText: 'Merci de répondre sincèrement');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 4);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: true);
    };

    yield 'xQuestion4' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 16);
        $multipleChoiceQuestion->setTitle(title: 'Classez vos choix');
        $multipleChoiceQuestion->setHelpText(helpText: 'Pour chaque valeur, vous pouvez assigner un classement ou glisser-déposer au bon endroit dans la colonne de droite.');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 6);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
        $multipleChoiceQuestion->setValidationRule(validationRule: $fixtures->getReference(name: 'validationRule2', class: MultipleChoiceQuestionValidationRule::class));
    };

    yield 'xQuestion5' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 17);
        $multipleChoiceQuestion->setTitle(title: 'Sangohan / Vegeta ?');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 4);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: true);
    };

    yield 'xQuestion6' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 18);
        $multipleChoiceQuestion->setTitle(title: 'Choissez le meilleur logo');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 3);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
    };

    yield 'xQuestion7' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 19);
        $multipleChoiceQuestion->setTitle(title: 'Est-ce que Martoni a encore une balle dans son chargeur ?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 8);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
    };

    yield 'xQuestion8' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 20);
        $multipleChoiceQuestion->setTitle(title: 'Comment trouvez-vous cette présentation ?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 8);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
    };

    yield 'xQuestion9' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 21);
        $multipleChoiceQuestion->setTitle(title: 'Quelle définition pour cette proposition ?');
        $multipleChoiceQuestion->setHelpText(helpText: 'Vous pouvez sélectionner bien évidemment plusieurs valeurs.');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setOtherAllowed(otherAllowed: true);
        $multipleChoiceQuestion->setType(type: 5);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
    };

    yield 'xQuestion10' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 22);
        $multipleChoiceQuestion->setTitle(title: 'En résumé');
        $multipleChoiceQuestion->setHelpText(helpText: 'Une seule réponse valable ici, faites le bon choix !');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setOtherAllowed(otherAllowed: true);
        $multipleChoiceQuestion->setType(type: 3);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
    };

    yield 'xQuestion11' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 23);
        $multipleChoiceQuestion->setTitle(title: 'Classez vos choix');
        $multipleChoiceQuestion->setHelpText(helpText: 'Pour chaque valeur, vous pouvez assigner un classement ou glisser-déposer au bon endroit dans la colonne de droite.');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 6);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
    };

    yield 'xQuestionHapNoel' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 24);
        $multipleChoiceQuestion->setTitle(title: 'Hap ou Noel ?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionHapCreation' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 25);
        $multipleChoiceQuestion->setTitle(title: 'Par qui Hap a t-il été créé ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionIsHapGood', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionIsHapGood' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 26);
        $multipleChoiceQuestion->setTitle(title: 'Hap est-il un homme bon ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionNoelFete' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 27);
        $multipleChoiceQuestion->setTitle(title: 'Noel a t-il un rapport avec la fête de Noël ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionNoelHatColor', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionNoelHatColor' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 28);
        $multipleChoiceQuestion->setTitle(title: 'De quelle couleur est le chapeau de Noël ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionMarvelOrDc' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 31);
        $multipleChoiceQuestion->setTitle(title: 'Plutôt Marvel ou DC ?');
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionDcSupermanLike' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 32);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Superman ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionDcBatmanLike', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionDcBatmanLike' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 33);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Batman ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionDcSupergirlLike', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionDcSupergirlLike' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 34);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Supergirl ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionEndConditionel', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionMarvelIronManLike' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 35);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Iron Man ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLike', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionMarvelLukeCageLike' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 36);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Luke Cage ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelThorLike', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionMarvelThorLike' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 37);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Thor ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionEndConditionel', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionEndConditionel' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 38);
        $multipleChoiceQuestion->setTitle(title: 'C\'est la fin mais j\'affiche quand même des choix');
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionHapNotGoodHowDareYou' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 39);
        $multipleChoiceQuestion->setTitle(title: 'Comment ça ce n\'est pas un homme bon, comment oses-tu ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'ljxQuestionRadio' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 40);
        $multipleChoiceQuestion->setTitle(title: 'Ceci est-il une question de type Radio ?');
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'ljxQuestionSelect' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 41);
        $multipleChoiceQuestion->setTitle(title: 'Ceci est-il une question de type Select ?');
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'ljxQuestionButton' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 42);
        $multipleChoiceQuestion->setTitle(title: 'Ceci est-il une question de type Boutton ?');
        $multipleChoiceQuestion->setType(type: 8);
    };

    yield 'ljxQuestionCheckbox' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 43);
        $multipleChoiceQuestion->setTitle(title: 'Ceci est-il une question de type Checkbox ?');
        $multipleChoiceQuestion->setType(type: 5);
    };

    yield 'ljxQuestionRanking' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 44);
        $multipleChoiceQuestion->setTitle(title: 'Ceci est-il une question de type Classement ?');
        $multipleChoiceQuestion->setType(type: 6);
    };

    yield 'xQuestionFavoriteFleuve' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 45);
        $multipleChoiceQuestion->setTitle(title: 'Votre fleuve préféré');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionHapGange' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 46);
        $multipleChoiceQuestion->setTitle(title: 'Comme tu as choisi Hap et le Gange, je t\'affiche cette question (dsl jui pas inspiré)');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionHapCreation', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionReactVue' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 47);
        $multipleChoiceQuestion->setTitle(title: 'Who is the best ?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestion12' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 48);
        $multipleChoiceQuestion->setTitle(title: 'Question Multiple?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestion13' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 49);
        $multipleChoiceQuestion->setTitle(title: 'J\'ai plusieurs choix?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestionHapNoelProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 2415);
        $multipleChoiceQuestion->setTitle(title: 'Hap ou Noel ?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionFavoriteFleuveProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 4515);
        $multipleChoiceQuestion->setTitle(title: 'Votre fleuve préféré');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionHapGangeProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 4615);
        $multipleChoiceQuestion->setTitle(title: 'Comme tu as choisi Hap et le Gange, je t\'affiche cette question (dsl jui pas inspiré)');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionHapCreationProposalForm15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionHapCreationProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 2515);
        $multipleChoiceQuestion->setTitle(title: 'Par qui Hap a t-il été créé ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionIsHapGoodProposalForm15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionIsHapGoodProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 2615);
        $multipleChoiceQuestion->setTitle(title: 'Hap est-il un homme bon ?');
        $multipleChoiceQuestion->setType(type: 4);
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: MultipleChoiceQuestion::class));
    };

    yield 'xQuestionNoelFeteProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 2715);
        $multipleChoiceQuestion->setTitle(title: 'Noel a t-il un rapport avec la fête de Noël ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionNoelHatColorProposalForm15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionNoelHatColorProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 2815);
        $multipleChoiceQuestion->setTitle(title: 'De quelle couleur est le chapeau de Noël ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionMarvelOrDcProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3115);
        $multipleChoiceQuestion->setTitle(title: 'Plutôt Marvel ou DC ?');
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionDcSupermanLikePForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3215);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Superman ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionDcBatmanLikeProposalForm15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionDcBatmanLikeProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3315);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Batman ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionDcSupergirlLikePF15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionDcSupergirlLikePF15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3415);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Supergirl ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionEndConditionProposalForm15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionMarvelIronManLikeProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3515);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Iron Man ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLikePF15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionMarvelLukeCageLikePF15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3615);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Luke Cage ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelThorLikePF15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionMarvelThorLikePF15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3715);
        $multipleChoiceQuestion->setTitle(title: 'T\'aimes bien Thor ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionEndConditionProposalForm15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionEndConditionProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3815);
        $multipleChoiceQuestion->setTitle(title: 'C\'est la fin mais j\'affiche quand même des choix');
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionHapNotGoodProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3915);
        $multipleChoiceQuestion->setTitle(title: 'Comment ça ce n\'est pas un homme bon, comment oses-tu ?');
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: MultipleChoiceQuestion::class));
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestion16' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3916);
        $multipleChoiceQuestion->setTitle(title: 'Classez vos choix');
        $multipleChoiceQuestion->setHelpText(helpText: 'Pour chaque valeur, vous pouvez assigner un classement ou glisser-déposer au bon endroit dans la colonne de droite.');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 6);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: true);
    };

    yield 'xQuestionWithLotOfChoices' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3917);
        $multipleChoiceQuestion->setTitle(title: 'Choisissez votre choix préféré');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionIdfGrandOrLocal' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3918);
        $multipleChoiceQuestion->setTitle(title: 'Je souhaite...');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setPrivate(private: true);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestionIdfGrandProjet1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3919);
        $multipleChoiceQuestion->setTitle(title: 'Je suis...');
        $multipleChoiceQuestion->setPrivate(private: true);
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 3);
        $multipleChoiceQuestion->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: $fixtures->getReference(name: 'sQuestionIdfGrandProjectPorteur2', class: SimpleQuestion::class));
    };

    yield 'xQuestionIdfProjetLocal1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3920);
        $multipleChoiceQuestion->setTitle(title: 'Je suis...');
        $multipleChoiceQuestion->setPrivate(private: true);
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestionIdfProjetLocalAssociation1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3921);
        $multipleChoiceQuestion->setTitle(title: 'Avez-vous un numéro SIRET ? (Pour les associations)');
        $multipleChoiceQuestion->setPrivate(private: true);
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestionIdfPLocalAssocWithoutSiret1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3922);
        $multipleChoiceQuestion->setTitle(title: 'Avez-vous un numéro RNA (ou WALDEC pour les associations créées avant 2010)');
        $multipleChoiceQuestion->setPrivate(private: true);
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestion17' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3923);
        $multipleChoiceQuestion->setTitle(title: 'J\'ai plusieurs choix leu?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestionEvalIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3924);
        $multipleChoiceQuestion->setTitle(title: 'Existence juridique du candidat avérée');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestionEvalIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3925);
        $multipleChoiceQuestion->setTitle(title: 'Le projet répond à l’intérêt général et a une visée collective');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionEvalIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3926);
        $multipleChoiceQuestion->setTitle(title: 'Le projet ne correspond pas à une action de lobbying à visée commerciale ou à une action à visée politique');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 5);
    };

    yield 'xQuestionEvalIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3927);
        $multipleChoiceQuestion->setTitle(title: 'Les dépenses estimées par le porteur de projet sont-elles justifiées ?');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestionEvalIdf5' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3928);
        $multipleChoiceQuestion->setTitle(title: 'Le projet est-il concret et rapidement réalisable (démarrage dans l’année et durée de réalisation envisagée compatible avec le projet décrit)');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 5);
    };

    yield 'xQuestionEvalIdf6' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3929);
        $multipleChoiceQuestion->setTitle(title: 'Avis sur la faisabilité technique, juridique et financière du projet');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 8);
    };

    yield 'xQuestionFoodGrape' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3930);
        $multipleChoiceQuestion->setTitle(title: 'T\'es plus raisin noir ou vert ?');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'xQuestionFoodMcdoBk' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3931);
        $multipleChoiceQuestion->setTitle(title: 'Team mcdo ou BK ?');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'xQuestionFoodNoIdea' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3932);
        $multipleChoiceQuestion->setTitle(title: 'Coches ce que tu veux');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 5);
    };

    yield 'xQuestionFoodApple' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3933);
        $multipleChoiceQuestion->setTitle(title: 'Quel type de pomme es-tu ?');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 8);
    };

    yield 'questionnaireProjectOwnerQuestionFoodGrape' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3940);
        $multipleChoiceQuestion->setTitle(title: 'T\'es plus raisin noir ou vert ?');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'questionnaireProjectOwnerQuestionFoodMcdoBk' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3941);
        $multipleChoiceQuestion->setTitle(title: 'Team mcdo ou BK ?');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 4);
    };

    yield 'questionnaireProjectOwnerQuestionFoodNoIdea' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3942);
        $multipleChoiceQuestion->setTitle(title: 'Coches ce que tu veux');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 5);
    };

    yield 'questionnaireProjectOwnerQuestionFoodApple' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3943);
        $multipleChoiceQuestion->setTitle(title: 'Quel type de pomme es-tu ?');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 8);
    };

    yield 'xQuestion18' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3944);
        $multipleChoiceQuestion->setTitle(title: 'Votre catégorie socio-professionnel');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 8);
        $multipleChoiceQuestion->setRandomQuestionChoices(randomQuestionChoices: false);
    };

    yield 'xQuestionConditionRequise1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3945);
        $multipleChoiceQuestion->setTitle(title: 'Quelle est conditions requise favorite ?');
        $multipleChoiceQuestion->setRequired(required: true);
        $multipleChoiceQuestion->setType(type: 3);
    };

    yield 'questionJump1' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3946);
        $multipleChoiceQuestion->setTitle(title: 'Q1');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 8);
        $multipleChoiceQuestion->setTemporaryId(temporaryId: 'e3e19281-48bb-48ec-a5c6-1eb2d1804276');
    };

    yield 'questionJump2' => static function (PlatformFixtures $fixtures): Generator {
        $multipleChoiceQuestion = new MultipleChoiceQuestion();

        yield $multipleChoiceQuestion;
        $multipleChoiceQuestion->setId(id: 3947);
        $multipleChoiceQuestion->setTitle(title: 'Q2');
        $multipleChoiceQuestion->setRequired(required: false);
        $multipleChoiceQuestion->setType(type: 8);
    };
})();
