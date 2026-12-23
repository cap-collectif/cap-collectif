<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalStepPaperVoteCounter;
use Capco\AppBundle\Entity\Steps\AbstractStep;

return (static function (): Generator {
    yield 'qaPaperVotesPetitionInProgress' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 15470);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionInProgress', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionAlmostReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 148900);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionAlmostReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionThresholdReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 150000);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionThresholdReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionThresholdExceeded' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 198229);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionThresholdExceeded', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionDeadlineReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 198230);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionDeadlineReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionArchived' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 15470);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionArchived', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionDeadlineNotArchivedYet' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 320);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionDeadlineNotArchivedYet', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionArchivedNoStatus' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 2100);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionArchivedNoStatus', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionArchivedLongStatus' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 8640);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionArchivedLongStatus', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionClosedStepReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 198230);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionClosedStepReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionClosed', class: AbstractStep::class));
    };

    yield 'qaPaperVotesPetitionClosedStepNotReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 15470);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionClosedStepNotReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionClosed', class: AbstractStep::class));
    };
})();
