<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;

return (static function (): Generator {
    yield 'questionchoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice1');
        $questionChoice->setTitle(title: 'Athlétisme');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
    };

    yield 'questionchoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice2');
        $questionChoice->setTitle(title: 'Natation');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
    };

    yield 'questionchoice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice3');
        $questionChoice->setTitle(title: 'Sports collectifs');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
    };

    yield 'questionchoice4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice4');
        $questionChoice->setTitle(title: 'Sports individuels');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
    };

    yield 'questionchoice5' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice5');
        $questionChoice->setTitle(title: 'Maxime Arrouard');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion2', class: AbstractQuestion::class));
    };

    yield 'questionchoice6' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice6');
        $questionChoice->setTitle(title: 'Superman');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion2', class: AbstractQuestion::class));
    };

    yield 'questionchoice7' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice7');
        $questionChoice->setTitle(title: 'Cyril Lage');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion2', class: AbstractQuestion::class));
    };

    yield 'questionchoice8' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice8');
        $questionChoice->setTitle(title: 'Spylou Super Sayen');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion2', class: AbstractQuestion::class));
    };

    yield 'questionchoice9' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice9');
        $questionChoice->setTitle(title: 'Trop fort (Mon sonotone est tout neuf)');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion3', class: AbstractQuestion::class));
    };

    yield 'questionchoice10' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice10');
        $questionChoice->setTitle(title: 'Assez fort (Mon sonotone est mal réglé)');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion3', class: AbstractQuestion::class));
    };

    yield 'questionchoice11' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice11');
        $questionChoice->setTitle(title: 'Pas assez fort (Mon sonotone est en panne)');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion3', class: AbstractQuestion::class));
    };

    yield 'questionchoice12' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice12');
        $questionChoice->setTitle(title: 'Choix 1');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setDescription(description: 'Description');
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion4', class: AbstractQuestion::class));
    };

    yield 'questionchoice13' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice13');
        $questionChoice->setTitle(title: 'Choix 2');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setDescription(description: 'Description');
        $questionChoice->setImage(image: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion4', class: AbstractQuestion::class));
    };

    yield 'questionchoice14' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice14');
        $questionChoice->setTitle(title: 'Choix 3 avec un titre très long pour le test du rendu');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion4', class: AbstractQuestion::class));
    };

    yield 'questionchoice15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice15');
        $questionChoice->setTitle(title: 'Sangohan');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion5', class: AbstractQuestion::class));
    };

    yield 'questionchoice16' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice16');
        $questionChoice->setTitle(title: 'Végéta');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion5', class: AbstractQuestion::class));
    };

    yield 'questionchoice17' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice17');
        $questionChoice->setTitle(title: 'Logo 1');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setImage(image: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion6', class: AbstractQuestion::class));
    };

    yield 'questionchoice18' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice18');
        $questionChoice->setTitle(title: 'Logo 2');
        $questionChoice->setImage(image: $fixtures->getReference(name: 'MediaProject2', class: Media::class));
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion6', class: AbstractQuestion::class));
    };

    yield 'questionchoice19' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice19');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setColor(color: '#5bc0de');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice20' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice20');
        $questionChoice->setTitle(title: 'Il bluffe');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice200' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice200');
        $questionChoice->setTitle(title: 'Il bluffe');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice202' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice202');
        $questionChoice->setTitle(title: 'Il bluffebluffebluffebluffe');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice203' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice203');
        $questionChoice->setTitle(title: 'Il bluffebluffebluffebluffe');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice204' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice204');
        $questionChoice->setTitle(title: 'Il bluffeoupasououi');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice205' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice205');
        $questionChoice->setTitle(title: 'Il bluffe');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice206' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice206');
        $questionChoice->setTitle(title: 'Il bluffe');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice207' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice207');
        $questionChoice->setTitle(title: 'Il bluffe');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
    };

    yield 'questionchoice21' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice21');
        $questionChoice->setTitle(title: 'Du pur bullshit');
        $questionChoice->setColor(color: '#5cb85c');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion8', class: AbstractQuestion::class));
    };

    yield 'questionchoice22' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice22');
        $questionChoice->setTitle(title: 'Au top');
        $questionChoice->setColor(color: '#ffffff');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion8', class: AbstractQuestion::class));
    };

    yield 'questionchoice23' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice23');
        $questionChoice->setTitle(title: 'Incohérente');
        $questionChoice->setColor(color: '#ffffff');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion9', class: AbstractQuestion::class));
    };

    yield 'questionchoice24' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice24');
        $questionChoice->setTitle(title: 'C\'est de la diffamation !');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion9', class: AbstractQuestion::class));
    };

    yield 'questionchoice25' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice25');
        $questionChoice->setTitle(title: 'Que de la publicité (mensongère en plus !)');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion9', class: AbstractQuestion::class));
    };

    yield 'questionchoice26' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice26');
        $questionChoice->setTitle(title: 'Je dis oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion10', class: AbstractQuestion::class));
    };

    yield 'questionchoice27' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice27');
        $questionChoice->setTitle(title: 'Je dis non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion10', class: AbstractQuestion::class));
    };

    yield 'questionchoice28' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice28');
        $questionChoice->setTitle(title: 'J\'ai rien compris');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion10', class: AbstractQuestion::class));
    };

    yield 'questionchoice29' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice29');
        $questionChoice->setTitle(title: 'Compréhensible');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion11', class: AbstractQuestion::class));
    };

    yield 'questionchoice30' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice30');
        $questionChoice->setTitle(title: 'Réalisable');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion11', class: AbstractQuestion::class));
    };

    yield 'questionchoice31' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice31');
        $questionChoice->setTitle(title: 'Importante');
        $questionChoice->setDescription(description: 'Description de ma valeur importante !');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion11', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHap' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceHap');
        $questionChoice->setTitle(title: 'Hap');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoel', class: AbstractQuestion::class));
    };

    yield 'questionchoiceNoel' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceNoel');
        $questionChoice->setTitle(title: 'Noel');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoel', class: AbstractQuestion::class));
    };

    yield 'questionchoiceLeGange' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoicLeGange');
        $questionChoice->setTitle(title: 'Le gange');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
    };

    yield 'questionchoiceLeNil' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceLeNil');
        $questionChoice->setTitle(title: 'Le nil');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
    };

    yield 'questionchoiceLaSeine' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceLaSeine');
        $questionChoice->setTitle(title: 'La seine');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
    };

    yield 'questionchoiceAmazone' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceAmazone');
        $questionChoice->setTitle(title: 'L\'Amazone');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapGangeOui' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceHapGangeOui');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapGange', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapGangeNon' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceHapGangeNon');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapGange', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapJvc' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceJvc');
        $questionChoice->setTitle(title: 'JVC');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapCreation', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapTesla' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceTesla');
        $questionChoice->setTitle(title: 'Tesla');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapCreation', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapCisla' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceCisla');
        $questionChoice->setTitle(title: 'Cisla');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapCreation', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapBonOui' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceHapBonOui');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIsHapGood', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapBonNon' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceHapBonNon');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIsHapGood', class: AbstractQuestion::class));
    };

    yield 'questionchoiceNoelOui' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceNoelOui');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelFete', class: AbstractQuestion::class));
    };

    yield 'questionchoiceNoelNonBaka' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceNoelNonBaka');
        $questionChoice->setTitle(title: 'Non baka');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelFete', class: AbstractQuestion::class));
    };

    yield 'questionchoiceNoelRedHat' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceNoelRedHat');
        $questionChoice->setTitle(title: 'Rouge');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelHatColor', class: AbstractQuestion::class));
    };

    yield 'questionchoiceNoelGreenHat' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceNoelGreenHat');
        $questionChoice->setTitle(title: 'Vert');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelHatColor', class: AbstractQuestion::class));
    };

    yield 'questionchoiceNoelBlueHat' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceNoelBlueHat');
        $questionChoice->setTitle(title: 'Bleu');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelHatColor', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelOrDcMarvel' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelOrDcMarvel');
        $questionChoice->setTitle(title: 'Marvel');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelOrDcDc' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelOrDcDc');
        $questionChoice->setTitle(title: 'DC');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: AbstractQuestion::class));
    };

    yield 'questionchoiceDcSupermanYes' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceDcSupermanYes');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupermanLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceDcSupermanNo' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceDcSupermanNo');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupermanLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceDcBatmanYes' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceDcBatmanYes');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcBatmanLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceDcBatmanYes2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceDcBatmanYes2');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcBatmanLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceDcSupergirlYes' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceDcSupergirlYes');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupergirlLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceDcSupergirlNo' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceDcSupergirlNo');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupergirlLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelIronManYes' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelIronManYes');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelIronManLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelIronManNo' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelIronManNo');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelIronManLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelLukeCageYes' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelLukeCageYes');
        $questionChoice->setTitle(title: 'Oui c un bo chauve ténébreux');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelLukeCageYes2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelLukeCageYes2');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelLukeCageYes3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelLukeCageYes3');
        $questionChoice->setTitle(title: 'OUI');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelThorYes' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelThorYes');
        $questionChoice->setTitle(title: 'ui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelThorLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceMarvelThorNo' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceMarvelThorNo');
        $questionChoice->setTitle(title: 'nn');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelThorLike', class: AbstractQuestion::class));
    };

    yield 'questionchoiceEndConditionOk' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceEndConditionOk');
        $questionChoice->setTitle(title: 'Oki');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEndConditionel', class: AbstractQuestion::class));
    };

    yield 'questionchoiceEndConditionOk2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceEndConditionOk2');
        $questionChoice->setTitle(title: 'Doki');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEndConditionel', class: AbstractQuestion::class));
    };

    yield 'qChoiceHapNotGoodHowDareYouOki' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceHapNotGoodHowDareYouOki');
        $questionChoice->setTitle(title: 'Oki');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNotGoodHowDareYou', class: AbstractQuestion::class));
    };

    yield 'qChoiceHapNotGoodHowDareYouGpaslu' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceHapNotGoodHowDareYouGpaslu');
        $questionChoice->setTitle(title: 'mdr g pas lu');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNotGoodHowDareYou', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsARadio' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsARadio');
        $questionChoice->setTitle(title: 'Oui ceci est un champ de type radio');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionRadio', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsntARadio' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsntARadio');
        $questionChoice->setTitle(title: 'Non, ceci n\'est pas un champ de type radio');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionRadio', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsASelect' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsASelect');
        $questionChoice->setTitle(title: 'Oui ceci est un champ de type select');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionSelect', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsntASelect' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsntASelect');
        $questionChoice->setTitle(title: 'Non, ceci n\'est pas un champ de type select');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionSelect', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsAButton' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsAButton');
        $questionChoice->setTitle(title: 'Oui ceci est un champ de type boutton');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionButton', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsntAButton' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsntAButton');
        $questionChoice->setTitle(title: 'Non, ceci n\'est pas un champ de type boutton');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionButton', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsACheckbox' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsACheckbox');
        $questionChoice->setTitle(title: 'Oui ceci est un champ de type checkbox');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionCheckbox', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsntACheckbox' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsntACheckbox');
        $questionChoice->setTitle(title: 'Non, ceci n\'est pas un champ de type checkbox');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionCheckbox', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsARanking' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsARanking');
        $questionChoice->setTitle(title: 'Oui ceci est un champ de type classement');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionRanking', class: AbstractQuestion::class));
    };

    yield 'ljQuestionChoiceIsntARanking' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'ljQuestionChoiceIsntARanking');
        $questionChoice->setTitle(title: 'Non, ceci n\'est pas un champ de type classement');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'ljxQuestionRanking', class: AbstractQuestion::class));
    };

    yield 'QuestionChoiceReact' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'QuestionChoiceReact');
        $questionChoice->setTitle(title: 'React');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionReactVue', class: AbstractQuestion::class));
    };

    yield 'QuestionChoiceVue' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'QuestionChoiceVue');
        $questionChoice->setTitle(title: 'Vue');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionReactVue', class: AbstractQuestion::class));
    };

    yield 'questionchoice32' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice32');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion12', class: AbstractQuestion::class));
    };

    yield 'questionchoice33' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice33');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion12', class: AbstractQuestion::class));
    };

    yield 'questionchoice34' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice34');
        $questionChoice->setTitle(title: 'Peut être');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion12', class: AbstractQuestion::class));
    };

    yield 'questionchoice35' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice35');
        $questionChoice->setTitle(title: 'premier choix');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion13', class: AbstractQuestion::class));
    };

    yield 'questionchoice36' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice36');
        $questionChoice->setTitle(title: 'deuxième choix');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion13', class: AbstractQuestion::class));
    };

    yield 'questionchoice37' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice37');
        $questionChoice->setTitle(title: 'troisième choix');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion13', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceHapProposalForm15');
        $questionChoice->setTitle(title: 'Hap');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoelProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceNoelProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceNoelProposalForm15');
        $questionChoice->setTitle(title: 'Noel');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNoelProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceLeGangeProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoicLeGangeProposalForm15');
        $questionChoice->setTitle(title: 'Le gange');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceLeNilProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceLeNilProposalForm15');
        $questionChoice->setTitle(title: 'Le nil');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceLaSeineProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceLaSeineProposalForm15');
        $questionChoice->setTitle(title: 'La seine');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceAmazoneProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceAmazoneProposalForm15');
        $questionChoice->setTitle(title: 'L\'Amazone');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceHapGangeOuiProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceHapGangeOuiProposalForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapGangeProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceHapGangeNonProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceHapGangeNonProposalForm15');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapGangeProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapJvcProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceJvcProposalForm15');
        $questionChoice->setTitle(title: 'JVC');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapCreationProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapTeslaProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceTeslaProposalForm15');
        $questionChoice->setTitle(title: 'Tesla');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapCreationProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceHapCislaProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceCislaProposalForm15');
        $questionChoice->setTitle(title: 'Cisla');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapCreationProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceHapBonOuiProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceHapBonOuiProposalForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIsHapGoodProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceHapBonNonProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceHapBonNonProposalForm15');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIsHapGoodProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoiceNoelOuiProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceNoelOuiProposalForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelFeteProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceNoelNonBakaProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceNoelNonBakaProposalForm15');
        $questionChoice->setTitle(title: 'Non baka');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelFeteProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceNoelRedHatProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceNoelRedHatProposalForm15');
        $questionChoice->setTitle(title: 'Rouge');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelHatColorProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceNoelGreenHatProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceNoelGreenHatProposalForm15');
        $questionChoice->setTitle(title: 'Vert');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelHatColorProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceNoelBlueHatProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceNoelBlueHatProposalForm15');
        $questionChoice->setTitle(title: 'Bleu');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionNoelHatColorProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelOrDcMarvelPForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelOrDcMarvelPForm15');
        $questionChoice->setTitle(title: 'Marvel');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelOrDcDcProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelOrDcDcProposalForm15');
        $questionChoice->setTitle(title: 'DC');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceDcSupermanYesProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceDcSupermanYesProposalForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupermanLikePForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceDcSupermanNoProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceDcSupermanNoProposalForm15');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupermanLikePForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceDcBatmanYesProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceDcBatmanYesProposalForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcBatmanLikeProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceDcBatmanYes2ProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceDcBatmanYes2ProposalForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcBatmanLikeProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceDcSupergirlYesProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceDcSupergirlYesProposalForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupergirlLikePF15', class: AbstractQuestion::class));
    };

    yield 'qChoiceDcSupergirlNoProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceDcSupergirlNoProposalForm15');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionDcSupergirlLikePF15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelIronManYesPForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelIronManYesPForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelIronManLikeProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelIronManNoProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelIronManNoProposalForm15');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelIronManLikeProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelLukeCageYesPForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelLukeCageYesPForm15');
        $questionChoice->setTitle(title: 'Oui c un bo chauve ténébreux');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLikePF15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelLukeCageYes2PForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelLukeCageYes2PForm15');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLikePF15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelLukeCageYes3PForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelLukeCageYes3PForm15');
        $questionChoice->setTitle(title: 'OUI');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelLukeCageLikePF15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelThorYesProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelThorYesProposalForm15');
        $questionChoice->setTitle(title: 'ui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelThorLikePF15', class: AbstractQuestion::class));
    };

    yield 'qChoiceMarvelThorNoProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceMarvelThorNoProposalForm15');
        $questionChoice->setTitle(title: 'nn');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionMarvelThorLikePF15', class: AbstractQuestion::class));
    };

    yield 'qChoiceEndConditionOkProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceEndConditionOkProposalForm15');
        $questionChoice->setTitle(title: 'Oki');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEndConditionProposalForm15', class: AbstractQuestion::class));
    };

    yield 'qChoiceEndConditionOk2ProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qChoiceEndConditionOk2ProposalForm15');
        $questionChoice->setTitle(title: 'Doki');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEndConditionProposalForm15', class: AbstractQuestion::class));
    };

    yield 'hapNotGoodHowDareYouOkiPForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'hapNotGoodHowDareYouOkiPForm15');
        $questionChoice->setTitle(title: 'Oki');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNotGoodProposalForm15', class: AbstractQuestion::class));
    };

    yield 'hapNotGoodGpasluProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'HapNotGoodGpasluProposalForm15');
        $questionChoice->setTitle(title: 'mdr g pas lu');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionHapNotGoodProposalForm15', class: AbstractQuestion::class));
    };

    yield 'questionchoice38' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice38');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: bonsoir #38');
        $questionChoice->setPosition(position: 38);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice39' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice39');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: bonjoir #39');
        $questionChoice->setPosition(position: 39);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice40' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice40');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: rododindron #40');
        $questionChoice->setPosition(position: 40);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice41' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice41');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: reDodindron #41');
        $questionChoice->setPosition(position: 41);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice42' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice42');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: aulomidé #42');
        $questionChoice->setPosition(position: 42);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice43' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice43');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: babinks #43');
        $questionChoice->setPosition(position: 43);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice44' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice44');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: skuu #44');
        $questionChoice->setPosition(position: 44);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice45' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice45');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: skurt #45');
        $questionChoice->setPosition(position: 45);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice46' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice46');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: brelique #46');
        $questionChoice->setPosition(position: 46);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice47' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice47');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: motorisé #47');
        $questionChoice->setPosition(position: 47);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice48' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice48');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: banane plantin #48');
        $questionChoice->setPosition(position: 48);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice49' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice49');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: chicken #49');
        $questionChoice->setPosition(position: 49);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice50' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice50');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: on est les nouveaux Beatles #50');
        $questionChoice->setPosition(position: 50);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice51' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice51');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: blyat #51');
        $questionChoice->setPosition(position: 51);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice52' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice52');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: cyka #52');
        $questionChoice->setPosition(position: 52);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice53' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice53');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: le mot #53');
        $questionChoice->setPosition(position: 53);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    yield 'questionchoice54' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice54');
        $questionChoice->setTitle(title: 'Je suis le titre pour tester la recherche sur le mot: le mort #54');
        $questionChoice->setPosition(position: 54);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion16', class: AbstractQuestion::class));
    };

    foreach (range(start: 55, end: 130) as $i) {
        yield 'questionchoice' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $questionChoice = new QuestionChoice();

            yield $questionChoice;
            $questionChoice->setId(id: 'questionchoice' . $i);
            $questionChoice->setTitle(title: 'Choix ' . $i);
            $questionChoice->setPosition(position: $i);
            $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionWithLotOfChoices', class: AbstractQuestion::class));
        };
    }

    yield 'questionchoice131' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice131');
        $questionChoice->setTitle(title: 'Premier choix.');
        $questionChoice->setPosition(position: 131);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion17', class: AbstractQuestion::class));
    };

    yield 'questionchoice132' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoice132');
        $questionChoice->setTitle(title: 'Deuxième choix.');
        $questionChoice->setPosition(position: 131);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion17', class: AbstractQuestion::class));
    };

    yield 'questionchoiceIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceIdf1');
        $questionChoice->setTitle(title: 'Déposer un Projet Local');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
    };

    yield 'questionchoiceIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionchoiceIdf2');
        $questionChoice->setTitle(title: 'Renseigner la présentation de mon Grand Projet');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
    };

    yield 'idfGrandProjet1Choice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfGrandProjet1Choice1');
        $questionChoice->setTitle(title: 'Un organisme public');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandProjet1', class: AbstractQuestion::class));
    };

    yield 'idfGrandProjet1Choice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfGrandProjet1Choice2');
        $questionChoice->setTitle(title: 'Une association');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandProjet1', class: AbstractQuestion::class));
    };

    yield 'idfGrandProjet1Choice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfGrandProjet1Choice3');
        $questionChoice->setTitle(title: 'Une entreprise');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandProjet1', class: AbstractQuestion::class));
    };

    yield 'idfGrandProjet1Choice4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfGrandProjet1Choice4');
        $questionChoice->setTitle(title: 'Un autre organisme privé');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandProjet1', class: AbstractQuestion::class));
    };

    yield 'idfProjetLocal1ChoiceOrgPub' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfProjetLocal1ChoiceOrgPub');
        $questionChoice->setTitle(title: 'Un organisme public');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
    };

    yield 'idfProjetLocal1ChoiceAssociation' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfProjetLocal1ChoiceAssociation');
        $questionChoice->setTitle(title: 'Une association');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
    };

    yield 'idfProjetLocal1ChoiceEntreprise' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfProjetLocal1ChoiceEntreprise');
        $questionChoice->setTitle(title: 'Une entreprise');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
    };

    yield 'idfProjetLocal1ChoiceOrgPriv' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfProjetLocal1ChoiceOrgPriv');
        $questionChoice->setTitle(title: 'Un autre organisme privé');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
    };

    yield 'idfProjetLocalAssociation1Choice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfProjetLocalAssociation1Choice1');
        $questionChoice->setTitle(title: 'J’ai un numéro SIRET');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
    };

    yield 'idfProjetLocalAssociation1Choice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfProjetLocalAssociation1Choice2');
        $questionChoice->setTitle(title: 'Je n’ai pas de numéro SIRET (implique récépissé de déclaration en Préfecture à joindre obligatoirement – voir pièces à joindre)');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
    };

    yield 'idfProjetLocalAssocWithoutSiret1Yes' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfassociationNoSiret1Yes');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfPLocalAssocWithoutSiret1', class: AbstractQuestion::class));
    };

    yield 'idfProjetLocalAssocWithoutSiret1No' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfassociationNoSiret1No');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfPLocalAssocWithoutSiret1', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion1C1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion1C1');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion1C2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion1C2');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion2C1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion2C1');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion2C2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion2C2');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion3C1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion3C1');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion3C2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion3C2');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion4C1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion4C1');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion4C2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion4C2');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion5C1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion5C1');
        $questionChoice->setTitle(title: 'Oui');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion5C2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion5C2');
        $questionChoice->setTitle(title: 'Non');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion6C1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion6C1');
        $questionChoice->setTitle(title: 'Positif');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
    };

    yield 'idfEvalQuestion6C2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'idfEvalQuestion6C2');
        $questionChoice->setTitle(title: 'Négatif');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
    };

    yield 'foodRaisinQuestionChoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodRaisinQuestionChoice1');
        $questionChoice->setTitle(title: 'Noir');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodGrape', class: AbstractQuestion::class));
    };

    yield 'foodRaisinQuestionChoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodRaisinQuestionChoice2');
        $questionChoice->setTitle(title: 'Vert');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodGrape', class: AbstractQuestion::class));
    };

    yield 'foodMcdoBkQuestionChoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodMcdoBkQuestionChoice1');
        $questionChoice->setTitle(title: 'Mcdo');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodMcdoBk', class: AbstractQuestion::class));
    };

    yield 'foodMcdoBkQuestionChoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodMcdoBkQuestionChoice2');
        $questionChoice->setTitle(title: 'Bk');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodMcdoBk', class: AbstractQuestion::class));
    };

    yield 'foodMcdoBkQuestionChoice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodMcdoBkQuestionChoice3');
        $questionChoice->setTitle(title: 'Kfc');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodMcdoBk', class: AbstractQuestion::class));
    };

    yield 'foodNoIdeaQuestionChoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodNoIdeaQuestionChoice1');
        $questionChoice->setTitle(title: 'Bk');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodNoIdea', class: AbstractQuestion::class));
    };

    yield 'foodNoIdeaQuestionChoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodNoIdeaQuestionChoice2');
        $questionChoice->setTitle(title: 'Kfc');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodNoIdea', class: AbstractQuestion::class));
    };

    yield 'foodNoIdeaQuestionChoice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodNoIdeaQuestionChoice3');
        $questionChoice->setTitle(title: 'Mcdo');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodNoIdea', class: AbstractQuestion::class));
    };

    yield 'foodNoIdeaQuestionChoice4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodNoIdeaQuestionChoice4');
        $questionChoice->setTitle(title: 'Flunch');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodNoIdea', class: AbstractQuestion::class));
    };

    yield 'foodAppleQuestionChoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodAppleQuestionChoice1');
        $questionChoice->setTitle(title: 'Gala');
        $questionChoice->setColor(color: '#FF4D00');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodApple', class: AbstractQuestion::class));
    };

    yield 'foodAppleQuestionChoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodAppleQuestionChoice2');
        $questionChoice->setTitle(title: 'Golden');
        $questionChoice->setColor(color: '#EDDB00');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodApple', class: AbstractQuestion::class));
    };

    yield 'foodAppleQuestionChoice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodAppleQuestionChoice3');
        $questionChoice->setTitle(title: 'Granny smith');
        $questionChoice->setColor(color: '#3AD400');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodApple', class: AbstractQuestion::class));
    };

    yield 'foodAppleQuestionChoice4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'foodAppleQuestionChoice4');
        $questionChoice->setTitle(title: 'Pink lady');
        $questionChoice->setColor(color: '#FF7400');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodApple', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerRaisinQuestionChoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoRaisinQuestionChoice1');
        $questionChoice->setTitle(title: 'Noir');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodGrape', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerRaisinQuestionChoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoRaisinQuestionChoice2');
        $questionChoice->setTitle(title: 'Vert');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodGrape', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerMcdoBkQuestionChoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoMcdoBkQuestionChoice1');
        $questionChoice->setTitle(title: 'Mcdo');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionFoodMcdoBk', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerMcdoBkQuestionChoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoMcdoBkQuestionChoice2');
        $questionChoice->setTitle(title: 'Bk');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodMcdoBk', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerMcdoBkQuestionChoice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoMcdoBkQuestionChoice3');
        $questionChoice->setTitle(title: 'Kfc');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodMcdoBk', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerNoIdeaQuestionChoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoNoIdeaQuestionChoice1');
        $questionChoice->setTitle(title: 'Bk');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodNoIdea', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerNoIdeaQuestionChoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoNoIdeaQuestionChoice2');
        $questionChoice->setTitle(title: 'Kfc');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodNoIdea', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerNoIdeaQuestionChoice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoNoIdeaQuestionChoice3');
        $questionChoice->setTitle(title: 'Mcdo');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodNoIdea', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerNoIdeaQuestionChoice4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoNoIdeaQuestionChoice4');
        $questionChoice->setTitle(title: 'Flunch');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodNoIdea', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerAppleQuestionChoice1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoAppleQuestionChoice1');
        $questionChoice->setTitle(title: 'Gala');
        $questionChoice->setColor(color: '#FF4D00');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodApple', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerAppleQuestionChoice2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoAppleQuestionChoice2');
        $questionChoice->setTitle(title: 'Golden');
        $questionChoice->setColor(color: '#EDDB00');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodApple', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerAppleQuestionChoice3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoAppleQuestionChoice3');
        $questionChoice->setTitle(title: 'Granny smith');
        $questionChoice->setColor(color: '#3AD400');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodApple', class: AbstractQuestion::class));
    };

    yield 'questionnaireProjetOwnerAppleQuestionChoice4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'qpoAppleQuestionChoice4');
        $questionChoice->setTitle(title: 'Pink lady');
        $questionChoice->setColor(color: '#FF7400');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionnaireProjectOwnerQuestionFoodApple', class: AbstractQuestion::class));
    };

    yield 'questionChoice133' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoice133');
        $questionChoice->setTitle(title: 'Sans profession');
        $questionChoice->setColor(color: '#FF7400');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion18', class: AbstractQuestion::class));
    };

    yield 'questionChoice134' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoice135');
        $questionChoice->setTitle(title: 'Profession libérale');
        $questionChoice->setColor(color: '#FF4D00');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestion18', class: AbstractQuestion::class));
    };

    yield 'questionChoiceConditionRequise1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceConditionRequise1');
        $questionChoice->setTitle(title: 'Nom');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionConditionRequise1', class: AbstractQuestion::class));
    };

    yield 'questionChoiceConditionRequise2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceConditionRequise2');
        $questionChoice->setTitle(title: 'Prénom');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionConditionRequise1', class: AbstractQuestion::class));
    };

    yield 'questionChoiceConditionRequise3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceConditionRequise3');
        $questionChoice->setTitle(title: 'Adresse');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionConditionRequise1', class: AbstractQuestion::class));
    };

    yield 'questionChoiceConditionRequise4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceConditionRequise4');
        $questionChoice->setTitle(title: 'Téléphone');
        $questionChoice->setPosition(position: 4);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionConditionRequise1', class: AbstractQuestion::class));
    };

    yield 'questionChoiceConditionRequise5' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceConditionRequise5');
        $questionChoice->setTitle(title: 'Date de naissance');
        $questionChoice->setPosition(position: 5);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'xQuestionConditionRequise1', class: AbstractQuestion::class));
    };

    yield 'questionChoiceJumpQuestionR1' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceJumpQuestionR1');
        $questionChoice->setTitle(title: 'R1');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionJump1', class: AbstractQuestion::class));
    };

    yield 'questionChoiceJumpQuestionR2' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceJumpQuestionR2');
        $questionChoice->setTitle(title: 'R2');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionJump1', class: AbstractQuestion::class));
    };

    yield 'questionChoiceJumpQuestionR3' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceJumpQuestionR3');
        $questionChoice->setTitle(title: 'R3');
        $questionChoice->setPosition(position: 3);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionJump1', class: AbstractQuestion::class));
    };

    yield 'questionChoiceJumpQuestionR4' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceJumpQuestionR4');
        $questionChoice->setTitle(title: 'R4');
        $questionChoice->setPosition(position: 1);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionJump2', class: AbstractQuestion::class));
        $questionChoice->setTemporaryId(temporaryId: '97d1d830-40fa-4e30-96c9-1a225250c0d3');
    };

    yield 'questionChoiceJumpQuestionR5' => static function (PlatformFixtures $fixtures): Generator {
        $questionChoice = new QuestionChoice();

        yield $questionChoice;
        $questionChoice->setId(id: 'questionChoiceJumpQuestionR5');
        $questionChoice->setTitle(title: 'R5');
        $questionChoice->setPosition(position: 2);
        $questionChoice->setQuestion(question: $fixtures->getReference(name: 'questionJump2', class: AbstractQuestion::class));
    };
})();
