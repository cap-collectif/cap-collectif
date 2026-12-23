<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\SelectionStep;

return (static function (): Generator {
    yield 'selection1' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'status4', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection2' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'status5', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection3' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep2', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection4' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal3', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection5' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal7', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep4', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection7' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal8', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep4', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection9' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal9', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep4', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection11' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal10', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep6', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection12' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal11', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep3', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection13' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal16', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep5', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection14' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal15', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep5', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection15' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal17', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep8', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection16' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal18', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep8', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection17' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionQuestionStepVoteClassement', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
    };

    yield 'selection18' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal105', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep3', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-05 00:05:00'));
    };

    yield 'selectionIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:01'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:02'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:03'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:04'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionIdf5' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:05'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionIdf6' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf6', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:06'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionExport' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'selectionExportProposals133', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepExport', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:07'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionExport2' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'selectionExportProposals134', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepExport', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:08'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionExport3' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'selectionExportProposals135', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepExport', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:09'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionExport4' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'selectionExportProposals136', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepExport', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:10'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusIdfAnalyse4', class: Status::class));
    };

    yield 'selectionstepVoteClassement1' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposal26', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstepVoteClassement', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:10'));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusVoteAvecClassement', class: Status::class));
    };

    yield 'selectionstepVoteIdf31' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'propositionPourTestLeDoublon', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdf3Vote', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionstepVoteIdf33' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalByFranceConnectUser', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdf3Vote', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionstepVoteIdf35' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'propositionAvecDesRs', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdf3Winners', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionstepVoteIdf36' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalLocationWithoutAddress', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdf3Vote', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    foreach (range(start: 1, end: 300) as $i) {
        yield 'selectionstepVoteIdfLocation' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $selection = new Selection();

            yield $selection;
            $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalLocation' . $i, class: Proposal::class));
            $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdf3Vote', class: SelectionStep::class));
            $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
        };
    }

    yield 'selectionVoteWorkflow1-1' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteA', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow1-2' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteB', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow1-3' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteC', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow1-4' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteD', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow1-5' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteE', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow1-6' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteF', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow2-1' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVote2-A', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote2', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow2-2' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVote2-B', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote2', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow2-3' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVote2-C', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote2', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionVoteWorkflow2-4' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVote2-D', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote2', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-01 00:00:10'));
    };

    yield 'selectionEmailingCollectVote1' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingCollectVote1', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepNoVoteEmailing', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-15 08:00:00'));
    };

    yield 'selectionEmailingCollectVote2' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingCollectVote2', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepNoVoteEmailing', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-15 08:00:00'));
    };

    yield 'selectionEmailingSelectionVote1' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingSelectionVote1', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepVoteEmailing', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-15 08:00:00'));
    };

    yield 'selectionEmailingSelectionVote2' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingSelectionVote2', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepVoteEmailing', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-15 08:00:00'));
    };

    yield 'selectionReviewPetitionInProgress' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'petitionInProgress', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepPetitionReview', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusPetitionReview', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'selectionReviewPetitionDeadlineReached' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'petitionDeadlineReached', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepPetitionReview', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusPetitionReview', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'selectionReviewPetitionArchived' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'petitionArchived', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepPetitionReview', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusPetitionReview', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'selectionReviewPetitionArchivedNoStatus' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'petitionArchivedNoStatus', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepPetitionReview', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'selectionReviewPetitionArchivedLongStatus' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'petitionArchivedLongStatus', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepPetitionReview', class: SelectionStep::class));
        $selection->setStatus(status: $fixtures->getReference(name: 'statusPetitionReviewLong', class: Status::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'selectionSecretBallotPetitionNoSignature' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'petitionNoSignature', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepPetitionSecretBallot', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'selectionSecretBallotPetitionInProgress' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'petitionInProgress', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepPetitionSecretBallot', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };

    yield 'selectionSecretBallotPetitionThresholdExceeded' => static function (PlatformFixtures $fixtures): Generator {
        $selection = new Selection();

        yield $selection;
        $selection->setProposal(proposal: $fixtures->getReference(name: 'petitionThresholdExceeded', class: Proposal::class));
        $selection->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepPetitionSecretBallot', class: SelectionStep::class));
        $selection->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-02 08:00:00'));
    };
})();
