<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;

return (static function (): Generator {
    yield 'analysisConfiguration1' => static function (PlatformFixtures $fixtures): Generator {
        $analysisConfiguration = new AnalysisConfiguration();

        yield $analysisConfiguration;
        $analysisConfiguration->setId(id: 'analysisConfiguration1');
        $analysisConfiguration->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform17', class: ProposalForm::class));
        $analysisConfiguration->setAnalysisStep(analysisStep: $fixtures->getReference(name: 'collectstep13', class: AbstractStep::class));
        $analysisConfiguration->setEffectiveDate(effectiveDate: null);
        $analysisConfiguration->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaire11', class: Questionnaire::class));
        $analysisConfiguration->addUnfavourableStatus(favourableStatus: $fixtures->getReference(name: 'status8', class: Status::class));
        $analysisConfiguration->addUnfavourableStatus(favourableStatus: $fixtures->getReference(name: 'status9', class: Status::class));
        $analysisConfiguration->setFavourableStatus(favourableStatus: $fixtures->getReference(name: 'status10', class: Status::class));
        $analysisConfiguration->setMoveToSelectionStep(moveToSelectionStep: $fixtures->getReference(name: 'selectionstep9', class: SelectionStep::class));
        $createdAt = new DateTime(datetime: '2015-01-01 02:00:00');
        $analysisConfiguration->setCreatedAt(createdAt: $createdAt);
        $analysisConfiguration->setUpdatedAt(updatedAt: $createdAt);
        $analysisConfiguration->setBody(body: 'Donner une définition de la sémantique semble pertinent avant de commencer cet article qui va traiter de la sémantique appliquée aux moteurs de recherche et à Google plus particulièrement  ! La sémantique est définie comme”une branche de la linguistique qui étudie les signifiés, ce dont on parle, ce que l’on veut énoncer. Sa branche symétrique, la syntaxe, concerne pour sa part le signifiant, sa forme, sa langue, sa graphie, sa grammaire…“. Pour son étymologie, le mot sémantique “est dérivé du grec σημαντικός (sêmantikos), « signifié » lui-même formé à partir de σημαίνω (sêmainô), « signifier, indiquer » ou σῆμα (sêma), « signe, marque ». Il a été repris à la fin du XIX e siècle par le linguiste français Michel Bréal, auteur du premier traité de sémantique”.');
    };

    yield 'analysisConfigurationIdf' => static function (PlatformFixtures $fixtures): Generator {
        $analysisConfiguration = new AnalysisConfiguration();

        yield $analysisConfiguration;
        $analysisConfiguration->setId(id: 'analysisConfigurationIdf');
        $analysisConfiguration->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $analysisConfiguration->setAnalysisStep(analysisStep: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: AbstractStep::class));
        $analysisConfiguration->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaireEvaluationIdf', class: Questionnaire::class));
        $analysisConfiguration->setEffectiveDate(effectiveDate: new DateTime(datetime: '2021-01-01 02:00:00'));
        $analysisConfiguration->addUnfavourableStatus(favourableStatus: $fixtures->getReference(name: 'statusIdfAnalyse1', class: Status::class));
        $analysisConfiguration->addUnfavourableStatus(favourableStatus: $fixtures->getReference(name: 'statusIdfAnalyse3', class: Status::class));
        $analysisConfiguration->setFavourableStatus(favourableStatus: $fixtures->getReference(name: 'statusIdfAnalyse2', class: Status::class));
        $analysisConfiguration->setMoveToSelectionStep(moveToSelectionStep: $fixtures->getReference(name: 'selectionStepIdfVote', class: SelectionStep::class));
        $createdAt = new DateTime(datetime: '2020-01-01 02:00:00');
        $analysisConfiguration->setCreatedAt(createdAt: $createdAt);
        $analysisConfiguration->setUpdatedAt(updatedAt: $createdAt);
        $analysisConfiguration->setBody(body: 'Commençons cette nouvelle année par la présentation d’un outil mais très performant. le QQOQC(C)P !' . "\n" . 'Le QQOQCCP (Quoi, Qui, Où, Quand, Comment, Combien, Pourquoi), appelé aussi méthode du questionnement est un outil d’aide à la résolution de problèmes comportant une liste quasi exhaustive d’informations sur la situation.' . "\n" . 'Très simple d’utilisation, le QQOQCCP s’utilise également dans diverses configurations telles que l’élaboration d’un nouveau processus ou encore la mise en place d’actions correctives.' . "\n" . 'La méthode QQOQCCP : Quoi, Qui, Où, Quand, Comment, Combien, Pourquoi,  est un outil adaptable à diverses problématiques permettant la récolte d’informations précises et exhaustives d’une situation et d’en mesurer le niveau de connaissance que l’on possède. Elle s’intègre parfaitement dans diverses démarches permettant entres autres :' . "\n" . 'de définir un processus ou de rédiger une procédure de préparer un rapport de donner les lignes directrices pour le lancement d’un plan d’action (PDCA) d’élaborer un diagnostic de déployer un 5S d’animer un brainstorming');
    };

    yield 'analysisConfigurationProjectOwner' => static function (PlatformFixtures $fixtures): Generator {
        $analysisConfiguration = new AnalysisConfiguration();

        yield $analysisConfiguration;
        $analysisConfiguration->setId(id: 'analysisConfigurationProjectOwner');
        $analysisConfiguration->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormProjectWithOwner', class: ProposalForm::class));
        $analysisConfiguration->setAnalysisStep(analysisStep: $fixtures->getReference(name: 'collectStepProjectWithOwner', class: AbstractStep::class));
        $analysisConfiguration->addUnfavourableStatus(favourableStatus: $fixtures->getReference(name: 'statusCollectStepProjectWithOwner', class: Status::class));
        $analysisConfiguration->setFavourableStatus(favourableStatus: $fixtures->getReference(name: 'statusCollectStepProjectWithOwner2', class: Status::class));
        $analysisConfiguration->setBody(body: 'choisissons bien');
    };
})();
