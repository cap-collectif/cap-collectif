<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\SelectionStep;

return (static function (): Generator {
    yield 'qaSelectionReviewPetitionInProgress' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionInProgress', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'qaSelectionStepPetitionReview', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionReview', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'qaSelectionReviewPetitionDeadlineReached' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionDeadlineReached', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'qaSelectionStepPetitionReview', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionReview', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'qaSelectionReviewPetitionArchived' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionArchived', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'qaSelectionStepPetitionReview', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionReview', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'qaSelectionReviewPetitionArchivedNoStatus' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionArchivedNoStatus', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'qaSelectionStepPetitionReview', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'qaSelectionReviewPetitionArchivedLongStatus' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionArchivedLongStatus', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'qaSelectionStepPetitionReview', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionReviewLong', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'qaSelectionSecretBallotPetitionNoSignature' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionNoSignature', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'qaSelectionStepPetitionSecretBallot', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'qaSelectionSecretBallotPetitionInProgress' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionInProgress', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'qaSelectionStepPetitionSecretBallot', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'qaSelectionSecretBallotPetitionThresholdExceeded' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionThresholdExceeded', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'qaSelectionStepPetitionSecretBallot', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };
})();
