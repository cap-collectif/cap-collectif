<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalStepPaperVoteCounter;
use Capco\AppBundle\Entity\Steps\AbstractStep;

return (static function (): Generator {
    yield 'ProposalStepPaperVoteCounterQ1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 2);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 4);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectQuestionVoteAvecClassement', class: AbstractStep::class));
    };

    yield 'ProposalStepPaperVoteCounterQ2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 1);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 2);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'question2', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectQuestionVoteAvecClassement', class: AbstractStep::class));
    };

    yield 'ProposalStepPaperVoteCounterQ3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 1);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 2);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectstepWithQuestions', class: AbstractStep::class));
    };

    yield 'ProposalStepPaperVoteCounterQ4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 2);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 4);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'question2', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectstep13', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionInProgress' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 15470);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionInProgress', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionAlmostReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 148900);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionAlmostReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionThresholdReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 150000);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionThresholdReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionThresholdExceeded' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 198229);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionThresholdExceeded', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionDeadlineReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 198230);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionDeadlineReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionArchived' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 15470);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionArchived', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionDeadlineNotArchivedYet' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 320);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionDeadlineNotArchivedYet', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionArchivedNoStatus' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 2100);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionArchivedNoStatus', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionArchivedLongStatus' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 8640);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionArchivedLongStatus', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionClosedStepReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 198230);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionClosedStepReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionClosed', class: AbstractStep::class));
    };

    yield 'paperVotesPetitionClosedStepNotReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStepPaperVoteCounter = new ProposalStepPaperVoteCounter();

        yield $proposalStepPaperVoteCounter;
        $proposalStepPaperVoteCounter->setTotalCount(totalCount: 15470);
        $proposalStepPaperVoteCounter->setTotalPointsCount(totalPointsCount: 0);
        $proposalStepPaperVoteCounter->setProposal(proposal: $fixtures->getReference(name: 'petitionClosedStepNotReached', class: Proposal::class));
        $proposalStepPaperVoteCounter->setStep(step: $fixtures->getReference(name: 'collectStepPetitionClosed', class: AbstractStep::class));
    };
})();
