<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AbstractLogicJumpCondition;
use Capco\AppBundle\Entity\LogicJump;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;

return (static function (): Generator {
    yield 'logicjump1' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump1');
        $logicJump->setPosition(position: 1);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionHapGange', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionFleuveHapLg1', class: AbstractLogicJumpCondition::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionFleuveGange', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump2' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump2');
        $logicJump->setPosition(position: 2);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionHapCreation', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionFleuveHap', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump3' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump3');
        $logicJump->setPosition(position: 3);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionFavoriteFleuve', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionNoelFete', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionNoel', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump4' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump4');
        $logicJump->setPosition(position: 4);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionMarvelIronManLike', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionMarvel', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump5' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump5');
        $logicJump->setPosition(position: 5);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionMarvelOrDc', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionDcSupermanLike', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionDc', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump10' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump10');
        $logicJump->setPosition(position: 10);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIsHapGood', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionHapNotGoodHowDareYou', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionHapGood', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump12' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump12');
        $logicJump->setPosition(position: 12);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'ljxQuestionRadio', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'ljxQuestionSelect', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionRadio', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump13' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump13');
        $logicJump->setPosition(position: 13);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'ljxQuestionSelect', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'ljxQuestionButton', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionSelect', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump14' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump14');
        $logicJump->setPosition(position: 14);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'ljxQuestionButton', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'ljxQuestionCheckbox', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionButton', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump15' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump15');
        $logicJump->setPosition(position: 15);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'ljxQuestionCheckbox', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'ljxQuestionRanking', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionCheckbox', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump1ProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump1ProposalForm15');
        $logicJump->setPosition(position: 1);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionHapGangeProposalForm15', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionFleuveHapProposalForm15', class: AbstractLogicJumpCondition::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionFleuveGangeProposalForm15', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump2ProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump2ProposalForm15');
        $logicJump->setPosition(position: 2);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionHapCreationProposalForm15', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionFleuveHapProposalForm15', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump3ProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump3ProposalForm15');
        $logicJump->setPosition(position: 3);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionFavoriteFleuveProposalForm15', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionNoelFeteProposalForm15', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionNoelProposalForm15', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump4ProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump4ProposalForm15');
        $logicJump->setPosition(position: 4);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionMarvelIronManLikeProposalForm15', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionMarvelProposalForm15', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump5ProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump5ProposalForm15');
        $logicJump->setPosition(position: 5);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionMarvelOrDcProposalForm15', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionDcSupermanLikePForm15', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionDcProposalForm15', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjump10ProposalForm15' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjump10ProposalForm15');
        $logicJump->setPosition(position: 10);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIsHapGoodProposalForm15', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionHapNotGoodProposalForm15', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljconditionHapGoodProposalForm15', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpIdfGrandProjet' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpIdfGrandProjet');
        $logicJump->setPosition(position: 1);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'sectionIdfGrandProjet', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectGrand', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpIdfProjetLocal' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpIdfProjetLocal');
        $logicJump->setPosition(position: 2);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'sectionIdfProjectLocal', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocal', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpLocalAssociation' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpLocalAssociation');
        $logicJump->setPosition(position: 1);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocalAssociation', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpLocalAssociationWithSiret' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpLocalAssociationWithSiret');
        $logicJump->setPosition(position: 1);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationSiret1', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocalAssociationSiret', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpLocalAssociatWithoutSiret' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpLocalAssociatWithoutSiret');
        $logicJump->setPosition(position: 2);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'xQuestionIdfPLocalAssocWithoutSiret1', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocalAssociationWithoutSiret', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpLocalAssociationYesRna' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpLocalAssociationYesRna');
        $logicJump->setPosition(position: 1);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfPLocalAssocWithoutSiret1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationRna1', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocalAssociationRna', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpLocalAssociationNoRna' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpLocalAssociationNoRna');
        $logicJump->setPosition(position: 2);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfPLocalAssocWithoutSiret1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'simplequestionIdfProjetLocalAssociationNoRna1', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocalAssocWithoutRna', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpLocalEntreprise' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpLocalEntreprise');
        $logicJump->setPosition(position: 2);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise1', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocalEntreprise', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpLocalOrgPriv' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpLocalOrgPriv');
        $logicJump->setPosition(position: 3);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'simplequestionIdfProjetLocalEntreprise1', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocalOrgPriv', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpLocalOrgPublic' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpLocalOrgPublic');
        $logicJump->setPosition(position: 4);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'simplequestionIdfProjetLocalOrgPublic1', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcIdfProjectLocalOrgPublic', class: AbstractLogicJumpCondition::class));
    };

    yield 'logicjumpQ1' => static function (PlatformFixtures $fixtures): Generator {
        $logicJump = new LogicJump();

        yield $logicJump;
        $logicJump->setId(id: 'logicjumpQ1');
        $logicJump->setPosition(position: 1);
        $logicJump->setOrigin(origin: $fixtures->getReference(name: 'questionJump1', class: AbstractQuestion::class));
        $logicJump->setDestination(destination: $fixtures->getReference(name: 'questionJump3', class: AbstractQuestion::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcLogicjumpQ1-1', class: AbstractLogicJumpCondition::class));
        $logicJump->addCondition(condition: $fixtures->getReference(name: 'ljcLogicjumpQ1-2', class: AbstractLogicJumpCondition::class));
    };
})();
