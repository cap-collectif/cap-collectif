<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ProgressStep;
use Capco\AppBundle\Entity\Proposal;

return (static function (): Generator {
    yield 'progressStep1' => static function (PlatformFixtures $fixtures): Generator {
        $progressStep = new ProgressStep();

        yield $progressStep;
        $progressStep->setId(id: 'progressStep1');
        $progressStep->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $progressStep->setTitle(title: 'Casser le gymnase');
        $progressStep->setStartAt(startAt: (new DateTime(datetime: '2017-01-03')));
        $progressStep->setEndAt(endAt: (new DateTime(datetime: '2017-11-03')));
    };

    yield 'progressStep2' => static function (PlatformFixtures $fixtures): Generator {
        $progressStep = new ProgressStep();

        yield $progressStep;
        $progressStep->setId(id: 'progressStep2');
        $progressStep->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $progressStep->setTitle(title: 'Reconstruire le gymnase');
        $progressStep->setStartAt(startAt: (new DateTime(datetime: '2018-11-03')));
        $progressStep->setEndAt(endAt: (new DateTime(datetime: '2018-11-20')));
    };

    yield 'progressStep3' => static function (PlatformFixtures $fixtures): Generator {
        $progressStep = new ProgressStep();

        yield $progressStep;
        $progressStep->setId(id: 'progressStep3');
        $progressStep->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $progressStep->setTitle(title: 'Recasser le gymnase');
        $progressStep->setStartAt(startAt: (new DateTime(datetime: '2018-01-01')));
    };

    yield 'progressStep4' => static function (PlatformFixtures $fixtures): Generator {
        $progressStep = new ProgressStep();

        yield $progressStep;
        $progressStep->setId(id: 'progressStep4');
        $progressStep->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $progressStep->setTitle(title: 'Faire un apéro dans les ruines du gymnase');
        $progressStep->setStartAt(startAt: (new DateTime(datetime: '2018-02-01')));
        $progressStep->setEndAt(endAt: (new DateTime(datetime: '2030-02-10')));
    };

    yield 'progressStep5' => static function (PlatformFixtures $fixtures): Generator {
        $progressStep = new ProgressStep();

        yield $progressStep;
        $progressStep->setId(id: 'progressStep5');
        $progressStep->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $progressStep->setTitle(title: 'Installer une chèvre dans le gymnase');
        $progressStep->setStartAt(startAt: (new DateTime(datetime: '2032-03-01')));
    };
})();
