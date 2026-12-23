<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;

return (static function (): Generator {
    yield 'priorModerationEmailProjectStep' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'priorModerationEmailProjectStep');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'priorModerationEmailStep', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'priorModerationEmailProject', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'priorModerationProjectStep' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'priorModerationProjectStep');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'priorModerationStep', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'priorModerationProject', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas3' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas3');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p3', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas4' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas4');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep4', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p4', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas5' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas5');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'ostep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pas6' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas6');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'ostep2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas7' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas7');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'ostep3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p3', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pas8' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas8');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'pstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas10' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas10');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep5', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p5', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas13' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas13');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'rstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pas14' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas14');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'rstep2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p5', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pas15' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas15');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas16' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas16');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pas46' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas46');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepWithQuestions', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pas17' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas17');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pas18' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas18');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 5);
    };

    yield 'pas19' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas19');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 6);
    };

    yield 'pasCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCollectVote');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepWithVote', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 7);
    };

    yield 'pas20' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas20');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p7', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas21' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas21');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep4', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p7', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas22' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas22');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep5', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p10', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas23' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas23');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep6', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 6);
    };

    yield 'pas24' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas24');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas25' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas25');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestep2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pasJump' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasJump');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestepJump', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pasJump2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasJump2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestepJump2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
        $projectAbstractStep->setPosition(position: 5);
    };

    yield 'pas26' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas26');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestep3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
        $projectAbstractStep->setPosition(position: 6);
    };

    yield 'pas27' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas27');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'pstep2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasRequirement' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasRequirement');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestep6', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
        $projectAbstractStep->setPosition(position: 7);
    };

    yield 'pas28' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas28');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep4', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas29' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas29');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep7', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p6', class: Project::class));
        $projectAbstractStep->setPosition(position: 10);
    };

    yield 'pas30' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas30');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep5', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p9', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas31' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas31');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep6', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p10', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas32' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas32');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep7', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p11', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas33' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas33');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep8', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p11', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas34' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas34');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'pstep3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p12', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas35' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas35');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep8', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p13', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas36' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas36');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'pstep4', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p14', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas37' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas37');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p15', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas38' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas38');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstepVoteClassement', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p15', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas39' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas39');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep9', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p17', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas40' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas40');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep10', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p18', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas41' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas41');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep11', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p19', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas42' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas42');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'pstep5', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p20', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas43' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas43');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep12', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p20', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas44' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas44');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectQuestionVoteAvecClassement', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p21', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas45' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas45');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionQuestionStepVoteClassement', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p21', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas47' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas47');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep6', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p19', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasMultiConsultation1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasMultiConsultation1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'multiCstep1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pas48' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas48');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestep4', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p18', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pas49' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas49');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestep5', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p24', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas50' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas50');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep7', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p18', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pas51' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas51');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstep8', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p20', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pas52' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas52');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstepOpinions', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'project25', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas53' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas53');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepWithQuestionsToTrash', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'project25', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas54' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas54');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstepProjectWithLongName', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'project26', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas55' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas55');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnaireStepLotChoices', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p8', class: Project::class));
        $projectAbstractStep->setPosition(position: 7);
    };

    yield 'pas56' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas56');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstep13', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectAnalyse', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pas57' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pas57');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionstep9', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectAnalyse', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasIdf1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepIdf', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasIdf2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasIdf3');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepIdfVote', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pasIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasIdf4');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepIdfWiners', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pasFr' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasFr');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepFrench', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p27', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasCorona' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCorona');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepCorona', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectCorona', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasExport' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasExport');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepExport', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectExport', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasExport2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasExport2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'multiCstepExport', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectExport', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasExport3' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasExport3');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepExport', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectExport', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pasExport4' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasExport4');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnaireStepExport', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectExport', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pasFood1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasFood1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnairestepFood1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectFood', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasCannabis1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCannabis1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepCannabis', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectCannabis', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasCafetier1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCafetier1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepCafetier', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectCafetier', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasOculusQuest1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasOculusQuest1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepOculusQuest', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectOculusQuest', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasConfinement1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasConfinement1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepConfinement', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectConfinement', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasWysiwyg1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWysiwyg1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepWysiwyg', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWysiwyg', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasMultiDebate1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasMultiDebate1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepMulti1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectMultiDebate', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasMultiDebate2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasMultiDebate2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepMulti2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectMultiDebate', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasBp3Idf1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBp3Idf1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepIdf3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf3', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasBp3ClosedIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBp3ClosedIdf1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepClosedIdf3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf3', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasBp3Idf2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBp3Idf2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepIdf3Analyse', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf3', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pasBp3Idf13' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBp3Idf13');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepIdf3Vote', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf3', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pasBp3Idf4' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBp3Idf4');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepIdf3Winners', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf3', class: Project::class));
        $projectAbstractStep->setPosition(position: 5);
    };

    yield 'pasBp3Idf5' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasBp3Idf5');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepSmsVoteIdf3', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectIdf3', class: Project::class));
        $projectAbstractStep->setPosition(position: 6);
    };

    yield 'pasWithOwner1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithOwner1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'pstepProjectWithOwner', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasWithOwner2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithOwner2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstepProjectOwner', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasWithOwner3' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithOwner3');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepProjectWithOwner', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pasWithOwner4' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithOwner4');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnaireStepProjectWithOwner', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pasWithOwner5' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithOwner5');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'questionnaireStepProjectWithOwner2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
        $projectAbstractStep->setPosition(position: 5);
    };

    yield 'pasWithOwner6' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithOwner6');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepProjectAdmin', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
        $projectAbstractStep->setPosition(position: 6);
    };

    yield 'pasWithAnonymousQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithAnonymousQuestionnaire');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithAnonymousQuestionnaire', class: Project::class));
        $projectAbstractStep->setPosition(position: 6);
    };

    yield 'pasWithAnonQuestionnaireOwner' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithAnonQuestionnaireOwner');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'qStepOwnerAnonQuestionnaire', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
        $projectAbstractStep->setPosition(position: 6);
    };

    yield 'pasWithPhoneVerifiedRequirement' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasWithPhoneVerifiedRequirement');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectSPhoneVerifRequire', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithPhoneVerifiedRequirement', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasDebateOpenWithoutVote' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasDebateOpenWithoutVote');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepOpenWithoutVote', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectDebateOpenWithoutVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasProjectArchived' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasProjectArchived');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'pstepProjectArchived', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectArchived', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasQProjectOrganization' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasQProjectOrganization');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'qStepOrga', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'rapportEvaluation', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasCollectProjectOrganization' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCollectProjectOrganization');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepOrga', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'rapportEvaluation', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasOtherStepHiddenWithoutEndDate' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasOtherStepHiddenWithoutEndDate');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'otherStepHiddenWithoutEndDate', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'p3', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasVisibilityRestricted' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasVisibilityRestricted');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectstepOrga2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectOrgaVisibilityAdminAndMe', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasCollectStepProposalArchiving' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCollectStepProposalArchiving');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepProposalArchiving', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectProposalArchiving', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasCollectStepWorkflowVote' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCollectStepWorkflowVote');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowVote', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWorkflowVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasSelectionStepWorkflowVote1' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasSelectionStepWorkflowVote1');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWorkflowVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasCollectStepWorkflowVote2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCollectStepWorkflowVote2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowVote2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWorkflowVote2', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasSelectionStepWorkflowVote2' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasSelectionStepWorkflowVote2');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote2', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWorkflowVote2', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasCollectStepVoteWorkflowVote' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasCollectStepVoteWorkflowVote');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWorkflowCollectVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasOtherStepOpened' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasOtherStepOpened');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'ostep4', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectWithOnlyOtherStepOpen', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasEmailingDebate' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasEmailingDebate');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'debateStepEmailing', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectForEmailingCollectVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasEmailingQuestionnaire' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasEmailingQuestionnaire');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'qStepEmailing', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectForEmailingCollectVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasEmailingCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasEmailingCollectVote');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepVoteEmailing', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectForEmailingCollectVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pasEmailingSelectionNoVote' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasEmailingSelectionNoVote');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepNoVoteEmailing', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectForEmailingCollectVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 4);
    };

    yield 'pasEmailingCollectNoVote' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasEmailingCollectNoVote');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepNoVoteEmailing', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectForEmailingSelectionVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasEmailingSelectionVote' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasEmailingSelectionVote');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepVoteEmailing', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectForEmailingSelectionVote', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasEmailingConsultation' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasEmailingConsultation');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'cstepEmailing', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectForEmailingConsultation', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasPetitionThreshold' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasPetitionThreshold');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectPetitionThreshold', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };

    yield 'pasPetitionReview' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasPetitionReview');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepPetitionReview', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectPetitionThreshold', class: Project::class));
        $projectAbstractStep->setPosition(position: 2);
    };

    yield 'pasPetitionSecretBallot' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasPetitionSecretBallot');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'selectionStepPetitionSecretBallot', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectPetitionThreshold', class: Project::class));
        $projectAbstractStep->setPosition(position: 3);
    };

    yield 'pasPetitionClosed' => static function (PlatformFixtures $fixtures): Generator {
        $projectAbstractStep = new ProjectAbstractStep();

        yield $projectAbstractStep;
        $projectAbstractStep->setId(id: 'pasPetitionClosed');
        $projectAbstractStep->setStep(step: $fixtures->getReference(name: 'collectStepPetitionClosed', class: AbstractStep::class));
        $projectAbstractStep->setProject(project: $fixtures->getReference(name: 'projectPetitionClosedStep', class: Project::class));
        $projectAbstractStep->setPosition(position: 1);
    };
})();
