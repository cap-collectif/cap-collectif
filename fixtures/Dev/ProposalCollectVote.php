<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 50) as $i) {
        yield 'proposalCollectVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (1999 + $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal14', class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep5', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $proposalCollectVote->setCreatedAt(createdAt: (new DateTime(datetime: '2017-02-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    yield 'proposalCollectVote51' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2051);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal24', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalCollectVote->setPosition(position: 2);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:51'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:51'));
    };

    yield 'proposalCollectVote52' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2052);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal25', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalCollectVote->setPosition(position: 1);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:52'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:52'));
    };

    yield 'proposalCollectVote53' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2053);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal26', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalCollectVote->setPosition(position: 0);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:53'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:53'));
    };

    yield 'questionCollectVote54' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2054);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectQuestionVoteAvecClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalCollectVote->setPosition(position: 0);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:54'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:54'));
    };

    yield 'questionCollectVote55' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2055);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'question2', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectQuestionVoteAvecClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalCollectVote->setPosition(position: 1);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:55'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:55'));
    };

    yield 'proposalCollectVote56' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2056);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal37', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepExport', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalCollectVote->setPosition(position: 1);
        $createdAt = new DateTime(datetime: '2019-03-01 00:00:00');
        $proposalCollectVote->setCreatedAt(createdAt: $createdAt);
        $proposalCollectVote->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'proposalCollectVote57' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2057);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal132', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepExport', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: false);
        $proposalCollectVote->setPosition(position: 0);
        $createdAt = new DateTime(datetime: '2019-03-01 00:00:01');
        $proposalCollectVote->setCreatedAt(createdAt: $createdAt);
        $proposalCollectVote->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'proposalCollectVote58' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2058);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal132', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepExport', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: false);
        $proposalCollectVote->setPosition(position: 0);
        $createdAt = new DateTime(datetime: '2019-03-01 00:00:02');
        $proposalCollectVote->setCreatedAt(createdAt: $createdAt);
        $proposalCollectVote->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'proposalCollectVote63' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2063);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal132', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepExport', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user_not_confirmed', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: false);
        $proposalCollectVote->setPosition(position: 1);
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-01 00:00:03'));
    };

    yield 'proposalCollectVote59' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2059);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal25', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $proposalCollectVote->setPosition(position: 1);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:56'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:56'));
    };

    yield 'proposalCollectVote60' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2060);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal26', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $proposalCollectVote->setPosition(position: 0);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:57'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:57'));
    };

    yield 'proposalCollectVote61' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2061);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal25', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $proposalCollectVote->setPosition(position: 0);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:58'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:58'));
    };

    yield 'proposalCollectVote62' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2062);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal26', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $proposalCollectVote->setPosition(position: 1);
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-03-01 00:00:59'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:00:59'));
    };

    yield 'proposalCollectVote64' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2064);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal25', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user_not_confirmed', class: User::class));
        $proposalCollectVote->setPosition(position: 0);
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:01:00'));
    };

    yield 'proposalCollectVote65' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2065);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal26', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user_not_confirmed', class: User::class));
        $proposalCollectVote->setPosition(position: 1);
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:01:01'));
    };

    yield 'proposalCollectVote66' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2066);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal24', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user_not_confirmed', class: User::class));
        $proposalCollectVote->setPosition(position: 2);
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-03-01 00:01:02'));
    };

    yield 'proposalCollectVote67' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2067);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalSmsVote1', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepSmsVoteIdf3', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalCollectVote->setPosition(position: 1);
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2022-03-01 00:01:02'));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2022-03-01 00:02:02'));
    };

    yield 'proposalCollectVote68' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2068);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalSmsVote2', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepSmsVoteIdf3', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalCollectVote->setPosition(position: 2);
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2022-03-01 00:01:02'));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2022-03-01 00:02:02'));
    };

    yield 'proposalCollectSmsVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2069);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalSmsVote1', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepSmsVoteIdf3', class: CollectStep::class));
        $proposalCollectVote->setPhone(phone: '+33611111111');
        $proposalCollectVote->setPosition(position: 1);
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2022-03-01 00:01:02'));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2022-03-01 00:02:02'));
        $proposalCollectVote->setIpAddress(ipAddress: '127.0.0.1');
        $proposalCollectVote->setParticipant(participant: $fixtures->getReference(name: 'participant3', class: Participant::class));
    };

    yield 'proposalCollectVoteWorkflow1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2070);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowCollectVoteA', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: CollectStep::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2024-01-03'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2024-01-03'));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: true);
    };

    yield 'proposalCollectVoteWorkflow2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2071);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowCollectVoteB', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: CollectStep::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2024-01-03'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2024-01-03'));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: true);
    };

    yield 'proposalCollectVoteWorkflow3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2072);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalWorkflowCollectVoteC', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: CollectStep::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2024-01-03'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2024-01-03'));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: true);
    };

    yield 'pcvEmailingCollectVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2073);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingCollectVote1', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepVoteEmailing', class: CollectStep::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-03'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-03'));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: true);
    };

    yield 'pcvEmailingCollectVote2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2074);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingCollectVote2', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepVoteEmailing', class: CollectStep::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-03'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-03'));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'emailingUser17', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: true);
    };

    yield 'pcvEmailingCollectVote3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2075);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingCollectVote2', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepVoteEmailing', class: CollectStep::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-03'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-03'));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'emailingUser18', class: User::class));
        $proposalCollectVote->setIsAccounted(isAccounted: true);
    };

    yield 'pcvEmailingCollectVote4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2076);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingCollectVote2', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepVoteEmailing', class: CollectStep::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-03'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2025-08-03'));
        $proposalCollectVote->setParticipant(participant: $fixtures->getReference(name: 'participantEmailingCampaign1', class: Participant::class));
        $proposalCollectVote->setIsAccounted(isAccounted: false);
    };

    yield 'pcvPetitionThresholdExceeded' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setId(id: 2077);
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'petitionThresholdExceeded', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2026-06-03 09:00:00'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-03 09:00:00'));
    };
})();
