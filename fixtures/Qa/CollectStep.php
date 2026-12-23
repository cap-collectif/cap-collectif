<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Steps\CollectStep;

return (static function (): Generator {
    yield 'collectStepBP' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'collectStepBP');
        $collectStep->setTitle(title: 'Dépôt des projets');
        $collectStep->setLabel(label: 'Dépôt');
        $collectStep->setBody(body: 'Déposez votre projet pour le budget participatif.');
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2024-02-01')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2031-12-31')));
    };

    yield 'qaCollectStepPetitionThreshold' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'qaCollectStepPetitionThreshold');
        $collectStep->setTitle(title: 'Dépôt et signature des pétitions');
        $collectStep->setLabel(label: 'Pétitions');
        $collectStep->setBody(body: 'À l’expiration du délai, chaque pétition publiée est archivée automatiquement, que le seuil de 150 000 signatures soit atteint ou non.');
        $collectStep->setTimeless(timeless: true);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2014-01-01 12:00:00')));
        $collectStep->setEndAt(endAt: null);
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVoteThreshold(voteThreshold: 150000);
        $collectStep->setProposalArchivedTime(proposalArchivedTime: 120);
        $collectStep->setProposalArchivedUnitTime(proposalArchivedUnitTime: 'MONTHS');
        $collectStep->setActionButtonLabel(actionButtonLabel: 'sign');
        $collectStep->setVoteButtonIcon(voteButtonIcon: 'pen');
    };

    yield 'qaCollectStepPetitionClosed' => static function (PlatformFixtures $fixtures): Generator {
        $collectStep = new CollectStep();

        yield $collectStep;
        $collectStep->setId(id: 'qaCollectStepPetitionClosed');
        $collectStep->setTitle(title: 'Dépôt et signature des pétitions (étape terminée)');
        $collectStep->setLabel(label: 'Pétitions closes');
        $collectStep->setBody(body: 'Étape terminée, on ne peut plus signer.');
        $collectStep->setTimeless(timeless: false);
        $collectStep->setStartAt(startAt: (new DateTime(datetime: '2024-01-01 12:00:00')));
        $collectStep->setEndAt(endAt: (new DateTime(datetime: '2025-01-01 12:00:00')));
        $collectStep->setVoteType(voteType: 1);
        $collectStep->setVoteThreshold(voteThreshold: 150000);
        $collectStep->setActionButtonLabel(actionButtonLabel: 'sign');
        $collectStep->setVoteButtonIcon(voteButtonIcon: 'pen');
    };
})();
