<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\AbstractStep;

return (static function (): Generator {
    yield 'priorModerationEmailRequirement' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'priorModerationEmailRequirement');
        $requirement->setType(type: 'EMAIL_VERIFIED');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'priorModerationEmailStep', class: AbstractStep::class));
    };

    yield 'requirement1' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement1');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setLabel(label: 'J\'atteste avoir plus de 16 ans');
        $requirement->setPosition(position: 4);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement2' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement2');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setLabel(label: 'J\'atteste résider sur l\'une des communes de la Métropole grenobloise');
        $requirement->setPosition(position: 5);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement3' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement3');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setLabel(label: 'J\'accepte d\'être recontacté par les services métropolitains pour vérifier la confirmité de ma signature aux conditions requises');
        $requirement->setPosition(position: 6);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement4' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement4');
        $requirement->setType(type: 'FIRSTNAME');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement5' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement5');
        $requirement->setType(type: 'LASTNAME');
        $requirement->setPosition(position: 2);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement6' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement6');
        $requirement->setType(type: 'PHONE');
        $requirement->setPosition(position: 3);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement7' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement7');
        $requirement->setType(type: 'DATE_OF_BIRTH');
        $requirement->setPosition(position: 7);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement10' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement10');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setLabel(label: 'J\'atteste avoir plus de 16 ans');
        $requirement->setPosition(position: 4);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement11' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement11');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setLabel(label: 'J\'atteste résider sur l\'une des communes de la Métropole grenobloise');
        $requirement->setPosition(position: 5);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement12' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement12');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setLabel(label: 'J\'accepte d\'être recontacté par les services métropolitains pour vérifier la confirmité de ma signature aux conditions requises');
        $requirement->setPosition(position: 6);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement13' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement13');
        $requirement->setType(type: 'FIRSTNAME');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement14' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement14');
        $requirement->setType(type: 'LASTNAME');
        $requirement->setPosition(position: 2);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement15' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement15');
        $requirement->setType(type: 'PHONE');
        $requirement->setPosition(position: 3);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionstepVoteClassement', class: AbstractStep::class));
    };

    yield 'requirement16' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement16');
        $requirement->setType(type: 'PHONE');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'cstep1', class: AbstractStep::class));
    };

    yield 'requirement17' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement17');
        $requirement->setType(type: 'POSTAL_ADDRESS');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectstepCorona', class: AbstractStep::class));
    };

    yield 'requirement18' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement18');
        $requirement->setType(type: 'FIRSTNAME');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'questionnairestep6', class: AbstractStep::class));
    };

    yield 'requirement19' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement19');
        $requirement->setType(type: 'LASTNAME');
        $requirement->setPosition(position: 2);
        $requirement->setStep(step: $fixtures->getReference(name: 'questionnairestep6', class: AbstractStep::class));
    };

    yield 'requirement20' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement20');
        $requirement->setType(type: 'POSTAL_ADDRESS');
        $requirement->setPosition(position: 3);
        $requirement->setStep(step: $fixtures->getReference(name: 'questionnairestep6', class: AbstractStep::class));
    };

    yield 'requirement21' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement21');
        $requirement->setType(type: 'IDENTIFICATION_CODE');
        $requirement->setPosition(position: 4);
        $requirement->setStep(step: $fixtures->getReference(name: 'questionnairestep6', class: AbstractStep::class));
    };

    yield 'requirementPhoneVerified' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirementPhoneVerified');
        $requirement->setType(type: 'PHONE_VERIFIED');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectSPhoneVerifRequire', class: AbstractStep::class));
    };

    yield 'requirement22' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement22');
        $requirement->setType(type: 'EMAIL_VERIFIED');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement23' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement23');
        $requirement->setType(type: 'FIRSTNAME');
        $requirement->setPosition(position: 2);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement24' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement24');
        $requirement->setType(type: 'LASTNAME');
        $requirement->setPosition(position: 3);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement25' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement25');
        $requirement->setType(type: 'PHONE');
        $requirement->setPosition(position: 4);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement26' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement26');
        $requirement->setType(type: 'PHONE_VERIFIED');
        $requirement->setPosition(position: 5);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement27' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement27');
        $requirement->setType(type: 'DATE_OF_BIRTH');
        $requirement->setPosition(position: 6);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement28' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement28');
        $requirement->setType(type: 'POSTAL_ADDRESS');
        $requirement->setPosition(position: 7);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement29' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement29');
        $requirement->setType(type: 'ZIP_CODE');
        $requirement->setPosition(position: 8);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement30' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement30');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setPosition(position: 9);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
        $requirement->setLabel(label: 'J\'atteste avoir plus de 16 ans');
    };

    yield 'requirement42' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement42');
        $requirement->setType(type: 'IDENTIFICATION_CODE');
        $requirement->setPosition(position: 10);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };

    yield 'requirement31' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement31');
        $requirement->setType(type: 'EMAIL_VERIFIED');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement32' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement32');
        $requirement->setType(type: 'FIRSTNAME');
        $requirement->setPosition(position: 2);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement33' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement33');
        $requirement->setType(type: 'LASTNAME');
        $requirement->setPosition(position: 3);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement34' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement34');
        $requirement->setType(type: 'PHONE');
        $requirement->setPosition(position: 4);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement35' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement35');
        $requirement->setType(type: 'PHONE_VERIFIED');
        $requirement->setPosition(position: 5);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement36' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement36');
        $requirement->setType(type: 'DATE_OF_BIRTH');
        $requirement->setPosition(position: 6);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement37' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement37');
        $requirement->setType(type: 'POSTAL_ADDRESS');
        $requirement->setPosition(position: 7);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement38' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement38');
        $requirement->setType(type: 'ZIP_CODE');
        $requirement->setPosition(position: 8);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement39' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement39');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setPosition(position: 9);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
        $requirement->setLabel(label: 'J\'atteste avoir plus de 16 ans');
    };

    yield 'requirement40' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement40');
        $requirement->setType(type: 'EMAIL_VERIFIED');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote2', class: AbstractStep::class));
    };

    yield 'requirement41' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement41');
        $requirement->setType(type: 'ZIP_CODE');
        $requirement->setPosition(position: 2);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote2', class: AbstractStep::class));
    };

    yield 'requirement43' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement43');
        $requirement->setType(type: 'EMAIL_VERIFIED');
        $requirement->setPosition(position: 1);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement44' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement44');
        $requirement->setType(type: 'FIRSTNAME');
        $requirement->setPosition(position: 2);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement45' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement45');
        $requirement->setType(type: 'LASTNAME');
        $requirement->setPosition(position: 3);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement46' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement46');
        $requirement->setType(type: 'PHONE');
        $requirement->setPosition(position: 4);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement47' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement47');
        $requirement->setType(type: 'PHONE_VERIFIED');
        $requirement->setPosition(position: 5);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement48' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement48');
        $requirement->setType(type: 'DATE_OF_BIRTH');
        $requirement->setPosition(position: 6);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement49' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement49');
        $requirement->setType(type: 'POSTAL_ADDRESS');
        $requirement->setPosition(position: 7);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement50' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement50');
        $requirement->setType(type: 'ZIP_CODE');
        $requirement->setPosition(position: 8);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement51' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement51');
        $requirement->setType(type: 'CHECKBOX');
        $requirement->setPosition(position: 9);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
        $requirement->setLabel(label: 'J\'atteste avoir plus de 16 ans');
    };

    yield 'requirement52' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement52');
        $requirement->setType(type: 'CONSENT_PRIVACY_POLICY');
        $requirement->setPosition(position: 0);
        $requirement->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: AbstractStep::class));
    };

    yield 'requirement53' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement53');
        $requirement->setType(type: 'CONSENT_PRIVACY_POLICY');
        $requirement->setPosition(position: 0);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote2', class: AbstractStep::class));
    };

    yield 'requirement54' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement54');
        $requirement->setType(type: 'CONSENT_PRIVACY_POLICY');
        $requirement->setPosition(position: 0);
        $requirement->setStep(step: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: AbstractStep::class));
    };

    yield 'requirement55' => static function (PlatformFixtures $fixtures): Generator {
        $requirement = new Requirement();

        yield $requirement;
        $requirement->setId(id: 'requirement55');
        $requirement->setType(type: 'CONSENT_PRIVACY_POLICY');
        $requirement->setPosition(position: 0);
        $requirement->setStep(step: $fixtures->getReference(name: 'qStepProjectAnonymousQuestionnaire', class: AbstractStep::class));
    };
})();
