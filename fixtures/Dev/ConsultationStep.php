<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\ConsultationStep;

return (static function (): Generator {
    yield 'cstep1' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep1');
        $consultationStep->setTitle(title: 'Collecte des avis');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-01')));
        $consultationStep->setEndAt(endAt: (new DateTime(datetime: '2032-11-01')));
        $consultationStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $consultationStep->setRequirementsReason(requirementsReason: 'Vous devez avoir un numéro de téléphone.');
    };

    yield 'cstep2' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep2');
        $consultationStep->setTitle(title: 'Collecte des avis pour une meilleur stratégie');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setStartAt(startAt: new DateTime(datetime: '2014-08-14'));
        $consultationStep->setEndAt(endAt: new DateTime(datetime: '2014-09-27'));
    };

    yield 'cstep3' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep3');
        $consultationStep->setTitle(title: 'Ma futur collecte de proposition');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setStartAt(startAt: new DateTime(datetime: '2015-09-20'));
        $consultationStep->setEndAt(endAt: new DateTime(datetime: '2015-10-20'));
    };

    yield 'cstep4' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep4');
        $consultationStep->setTitle(title: 'Projet');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-02')));
        $consultationStep->setEndAt(endAt: (new DateTime(datetime: '2032-11-02')));
    };

    yield 'cstep5' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep5');
        $consultationStep->setTitle(title: 'Elaboration de la Loi');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $consultationStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-03')));
        $consultationStep->setEndAt(endAt: (new DateTime(datetime: '2032-11-03')));
    };

    yield 'cstep6' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep6');
        $consultationStep->setTitle(title: 'Étape participation continue');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $consultationStep->setTimeless(timeless: true);
    };

    yield 'cstep7' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep7');
        $consultationStep->setTitle(title: 'Consultation step in private project (admin only)');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: 'Bonjour je suis une étape de consultation dans un projet réservé aux admins, ça va toi ?');
        $consultationStep->setTimeless(timeless: true);
    };

    yield 'cstep8' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstep8');
        $consultationStep->setTitle(title: 'Consultation step in project with custom access (group 2, 3)');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: 'Bonjour je suis une étape de consultation dans un projet avec un accès custom (2, 3), bien ?');
        $consultationStep->setTimeless(timeless: true);
    };

    yield 'multiCstep1' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'multiCstep1');
        $consultationStep->setTitle(title: 'Étape de multi-consultation');
        $consultationStep->setLabel(label: 'Multi consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: 'Je suis une belle étape de multi consultation, regardez comme je suis belle.');
        $consultationStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-03')));
        $consultationStep->setEndAt(endAt: (new DateTime(datetime: '2032-11-03')));
    };

    yield 'cstepOpinions' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstepOpinions');
        $consultationStep->setTitle(title: 'Consultation step in project with many opinions');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: 'Bonjour je suis une étape de consultation dans un projet avec pleins d\'opinions');
        $consultationStep->setTimeless(timeless: true);
    };

    yield 'cstepProjectWithLongName' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstepProjectWithLongName');
        $consultationStep->setTitle(title: 'Collecte des avis avec projet au nom très long');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-01')));
        $consultationStep->setEndAt(endAt: (new DateTime(datetime: '2032-11-01')));
        $consultationStep->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $consultationStep->setRequirementsReason(requirementsReason: 'Vous devez avoir un numéro de téléphone.');
    };

    yield 'multiCstepExport' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'multiCstepExport');
        $consultationStep->setTitle(title: 'Étape de multi-consultation export');
        $consultationStep->setLabel(label: 'Multi consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: 'Je suis une belle étape de multi consultation, regardez comme je suis belle.');
        $consultationStep->setStartAt(startAt: (new DateTime(datetime: '2019-11-03 20:30:55')));
        $consultationStep->setEndAt(endAt: (new DateTime(datetime: '2032-11-03 06:45:12')));
    };

    yield 'cstepProjectOwner' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstepProjectOwner');
        $consultationStep->setTitle(title: 'Étape de consultation dans un projet avec administrateur de projet');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: 'Je suis une belle étape de consultation au sein d\'un projet avec un administrateur de projet');
        $consultationStep->setStartAt(startAt: (new DateTime(datetime: '2020-11-03 20:30:55')));
        $consultationStep->setEndAt(endAt: (new DateTime(datetime: '2032-11-03 06:45:12')));
    };

    yield 'cstepEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $consultationStep = new ConsultationStep();

        yield $consultationStep;
        $consultationStep->setId(id: 'cstepEmailing');
        $consultationStep->setTitle(title: 'Étape de consultation pour emailing');
        $consultationStep->setLabel(label: 'Consultation');
        $consultationStep->setIsEnabled(isEnabled: true);
        $consultationStep->setBody(body: 'Cette consultation concerne les emailings');
        $consultationStep->setStartAt(startAt: (new DateTime(datetime: '2025-07-03 20:30:55')));
        $consultationStep->setEndAt(endAt: (new DateTime(datetime: '2025-09-03 06:45:12')));
    };
})();
