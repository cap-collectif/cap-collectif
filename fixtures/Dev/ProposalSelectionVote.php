<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposalSelectionVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1000);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:01'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:01'));
    };

    foreach (range(start: 4, end: 50) as $i) {
        yield 'proposalSelectionVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalSelectionVote = new ProposalSelectionVote();

            yield $proposalSelectionVote;
            $proposalSelectionVote->setId(id: (997 + $i));
            $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal3', class: Proposal::class));
            $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
            $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $proposalSelectionVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $proposalSelectionVote->setCreatedAt(createdAt: (new DateTime(datetime: '2017-02-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    yield 'proposalSelectionVote51' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1051);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal7', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep4', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:51'));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-01 00:00:51'));
    };

    yield 'proposalSelectionVote52' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1052);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal11', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep3', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:52'));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-01 00:00:52'));
    };

    yield 'proposalSelectionVote53' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1053);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal17', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep8', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalSelectionVote->setPrivate(private: false);
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:53'));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-01 00:00:53'));
    };

    yield 'proposalSelectionVote54' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1054);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal17', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep8', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:54'));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-01 00:00:54'));
    };

    yield 'proposalSelectionVote55' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1055);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal17', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep8', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:55'));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-01 00:00:55'));
    };

    yield 'proposalSelectionVote56' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1056);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal17', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep8', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:56'));
    };

    yield 'questionSelectionVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1057);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionQuestionStepVoteClassement', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:57'));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2017-02-01 00:00:57'));
        $proposalSelectionVote->setPrivate(private: false);
        $proposalSelectionVote->setPosition(position: 0);
    };

    yield 'exportSelectionVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1058);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'selectionExportProposals133', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepExport', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $createdAt = new DateTime(datetime: '2017-02-01 00:00:58');
        $proposalSelectionVote->setCreatedAt(createdAt: $createdAt);
        $proposalSelectionVote->setPublishedAt(publishedAt: $createdAt);
        $proposalSelectionVote->setPrivate(private: false);
        $proposalSelectionVote->setPosition(position: 0);
    };

    yield 'exportSelectionVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1059);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'selectionExportProposals134', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepExport', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $createdAt = new DateTime(datetime: '2017-02-01 00:00:59');
        $proposalSelectionVote->setCreatedAt(createdAt: $createdAt);
        $proposalSelectionVote->setPublishedAt(publishedAt: $createdAt);
        $proposalSelectionVote->setPrivate(private: false);
        $proposalSelectionVote->setPosition(position: 1);
    };

    yield 'exportSelectionVote2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1060);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'selectionExportProposals135', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepExport', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $createdAt = new DateTime(datetime: '2017-02-01 00:01:00');
        $proposalSelectionVote->setCreatedAt(createdAt: $createdAt);
        $proposalSelectionVote->setPublishedAt(publishedAt: $createdAt);
        $proposalSelectionVote->setPrivate(private: false);
        $proposalSelectionVote->setPosition(position: 2);
    };

    yield 'exportSelectionVote3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1061);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'selectionExportProposals136', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepExport', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $createdAt = new DateTime(datetime: '2017-02-01 00:01:01');
        $proposalSelectionVote->setCreatedAt(createdAt: $createdAt);
        $proposalSelectionVote->setPublishedAt(publishedAt: $createdAt);
        $proposalSelectionVote->setPrivate(private: false);
        $proposalSelectionVote->setPosition(position: 1);
    };

    yield 'proposalSelectionVote57' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1062);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal26', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstepVoteClassement', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalSelectionVote->setPosition(position: 0);
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:57'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:57'));
    };

    yield 'proposalSelectionVote58' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1063);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalByFranceConnectUser', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdf3Vote', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2022-01-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-03'));
        $proposalSelectionVote->setPosition(position: 0);
    };

    yield 'proposalSelectionVote59' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1064);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'propositionAvecDesRs', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdf3Winners', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalSelectionVote->setPosition(position: 0);
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2022-01-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-03'));
    };

    yield 'proposalSelectionVote60' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1065);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalByFranceConnectUser', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepIdf3Vote', class: SelectionStep::class));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2022-01-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2022-01-03'));
        $proposalSelectionVote->setPosition(position: 0);
    };

    yield 'proposalSelectionVoteMediator1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1066);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2024-01-01'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2024-01-01'));
        $proposalSelectionVote->setMediator(mediator: $fixtures->getReference(name: 'mediator1', class: Mediator::class));
        $proposalSelectionVote->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
        $proposalSelectionVote->setPosition(position: 0);
    };

    yield 'proposalSelectionVoteMediator2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1067);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposal3', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionstep1', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2024-01-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2024-01-03'));
        $proposalSelectionVote->setMediator(mediator: $fixtures->getReference(name: 'mediator1', class: Mediator::class));
        $proposalSelectionVote->setParticipant(participant: $fixtures->getReference(name: 'participant2', class: Participant::class));
        $proposalSelectionVote->setIsAccounted(isAccounted: false);
        $proposalSelectionVote->setPosition(position: 0);
    };

    yield 'proposalSelectionVoteWorkflow1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1068);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteA', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2024-01-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2024-01-03'));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalSelectionVote->setIsAccounted(isAccounted: true);
    };

    yield 'proposalSelectionVoteWorkflow2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1069);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteB', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2024-01-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2024-01-03'));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalSelectionVote->setIsAccounted(isAccounted: true);
    };

    yield 'proposalSelectionVoteWorkflow3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1070);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowVoteC', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepWorkflowVote1', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2024-01-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2024-01-03'));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalSelectionVote->setIsAccounted(isAccounted: true);
    };

    yield 'psvEmailingSelectionVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1071);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingSelectionVote1', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepVoteEmailing', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-03'));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $proposalSelectionVote->setIsAccounted(isAccounted: true);
    };

    yield 'proposalSelectionVoteEmailingCampaign2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1072);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingSelectionVote1', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepVoteEmailing', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-03'));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'emailingUser16', class: User::class));
        $proposalSelectionVote->setIsAccounted(isAccounted: false);
    };

    yield 'proposalSelectionVoteEmailingCampaign3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1073);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingSelectionVote1', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepVoteEmailing', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-03'));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'emailingUser13', class: User::class));
        $proposalSelectionVote->setIsAccounted(isAccounted: true);
    };

    yield 'proposalSelectionVoteEmailingCampaign4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSelectionVote = new ProposalSelectionVote();

        yield $proposalSelectionVote;
        $proposalSelectionVote->setId(id: 1074);
        $proposalSelectionVote->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingSelectionVote2', class: Proposal::class));
        $proposalSelectionVote->setSelectionStep(selectionStep: $fixtures->getReference(name: 'selectionStepVoteEmailing', class: SelectionStep::class));
        $proposalSelectionVote->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-03'));
        $proposalSelectionVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-03'));
        $proposalSelectionVote->setUser(author: $fixtures->getReference(name: 'emailingUser15', class: User::class));
        $proposalSelectionVote->setIsAccounted(isAccounted: true);
    };
})();
