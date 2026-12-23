<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Steps\ConsultationStep;

return (static function (): Generator {
    yield 'all' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'all');
        $consultation->setTitle(title: 'Toutes');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep3', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'default' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'default');
        $consultation->setTitle(title: 'Défaut');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep1', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'simple' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'simple');
        $consultation->setTitle(title: 'Simple');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep2', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'causes' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'causes');
        $consultation->setTitle(title: 'Causes');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep4', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'PJL' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'PJL');
        $consultation->setTitle(title: 'Projet de loi');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep5', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
        $consultation->setModeratingOnCreate(value: true);
        $consultation->setModeratingOnUpdate(value: true);
    };

    yield 'endless' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'endless');
        $consultation->setTitle(title: 'Projet sans fin');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep6', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield '1stConsultationMultiConsultationStep' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: '1stConsultationMultiConsultationStep');
        $consultation->setTitle(title: 'Première consultation');
        $consultation->setStep(step: $fixtures->getReference(name: 'multiCstep1', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
        $consultation->setDescription(description: 'Regardez comme je suis une cheba');
    };

    yield '2ndConsultationMultiConsultationStep' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: '2ndConsultationMultiConsultationStep');
        $consultation->setTitle(title: 'Deuxième consultation');
        $consultation->setStep(step: $fixtures->getReference(name: 'multiCstep1', class: ConsultationStep::class));
        $consultation->setPosition(position: 2);
    };

    yield 'private' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'private');
        $consultation->setTitle(title: 'Consultation in private project');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep7', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'customAccess' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'customAccess');
        $consultation->setTitle(title: 'Consultation in project with custom access');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstep8', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'consultationWithManyOpinions' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'consultationWithManyOpinions');
        $consultation->setTitle(title: 'Consultation in project with many opinions');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstepOpinions', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'consultationWithoutStep' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'consultationWithoutStep');
        $consultation->setTitle(title: 'Consultation in project without step');
        $consultation->setPosition(position: 1);
    };

    yield 'anotherConsultationWithoutStep' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'anotherConsultationWithoutStep');
        $consultation->setTitle(title: 'Another Consultation in project without step');
        $consultation->setPosition(position: 1);
    };

    yield 'multiConsult1' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'multiConsult1');
        $consultation->setTitle(title: 'Consultation in project with multi consult first part');
        $consultation->setStep(step: $fixtures->getReference(name: 'multiCstepExport', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'multiConsult2' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'multiConsult2');
        $consultation->setTitle(title: 'Consultation in project with multi consult second part');
        $consultation->setStep(step: $fixtures->getReference(name: 'multiCstepExport', class: ConsultationStep::class));
        $consultation->setPosition(position: 2);
    };

    yield 'consultationProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'consultationProjectWithOwner');
        $consultation->setTitle(title: 'Consultation dans un projet qui a un administrateur de projet');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstepProjectOwner', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };

    yield 'consultationEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $consultation = new Consultation();

        yield $consultation;
        $consultation->setId(id: 'consultationEmailing');
        $consultation->setTitle(title: 'Consultation pour emailing');
        $consultation->setStep(step: $fixtures->getReference(name: 'cstepEmailing', class: ConsultationStep::class));
        $consultation->setPosition(position: 1);
    };
})();
