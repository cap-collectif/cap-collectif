<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposalAnalysis1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis1');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userAnalyst', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class));
        $proposalAnalysis->setState(state: 'IN_PROGRESS');
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:01'))->modify(modifier: '+ 16 days');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis2');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userAnalyst2', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class));
        $proposalAnalysis->setState(state: 'IN_PROGRESS');
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:01'))->modify(modifier: '+ 15 days');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf1Max' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis3');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalAnalysis->setState(state: 'FAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:10');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf1Agui' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis4');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userAgui', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalAnalysis->setState(state: 'FAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:11');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf1Vinc' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis5');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userVincent', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalAnalysis->setState(state: 'UNFAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:12');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf1Jpec' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis6');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userJpec', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalAnalysis->setState(state: 'UNFAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:13');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf1Omar' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis7');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userOmar', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalAnalysis->setState(state: 'NONE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:14');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf1Theo' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis8');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userTheo', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalAnalysis->setState(state: 'TOO_LATE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:15');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf2Theo' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis9');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userTheo', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));
        $proposalAnalysis->setState(state: 'TOO_LATE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:16');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf2Jpec' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis10');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userJpec', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));
        $proposalAnalysis->setState(state: 'FAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:17');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf3Theo' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis11');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userTheo', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));
        $proposalAnalysis->setState(state: 'UNFAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:18');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf3Maxime' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis12');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));
        $proposalAnalysis->setState(state: 'UNFAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:19');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisIdf3Mickael' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis13');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userMickael', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));
        $proposalAnalysis->setState(state: 'UNFAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:20');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis14');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class));
        $proposalAnalysis->setState(state: 'IN_PROGRESS');
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:01'))->modify(modifier: '+ 17 days');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis15');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userAnalyst', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'assignedProposals122', class: Proposal::class));
        $proposalAnalysis->setState(state: 'FAVOURABLE');
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:01'))->modify(modifier: '+ 18 days');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis16');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userAnalyst', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'assignedProposals123', class: Proposal::class));
        $proposalAnalysis->setState(state: 'UNFAVOURABLE');
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:01'))->modify(modifier: '+ 19 days');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis17');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userAnalyst', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'assignedProposals124', class: Proposal::class));
        $proposalAnalysis->setState(state: 'NONE');
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:01'))->modify(modifier: '+ 20 days');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis7' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis18');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor2', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class));
        $proposalAnalysis->setState(state: 'FAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:21');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis8' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis19');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userAnalyst', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class));
        $proposalAnalysis->setState(state: 'IN_PROGRESS');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:22');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis9' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis20');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userAnalyst', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'assignedProposals125', class: Proposal::class));
        $proposalAnalysis->setState(state: 'TOO_LATE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:23');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysis10' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysis21');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userVincent', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class));
        $proposalAnalysis->setState(state: 'IN_PROGRESS');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:24');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalysisProjectWithOwnerMax' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysis = new ProposalAnalysis();

        yield $proposalAnalysis;
        $proposalAnalysis->setId(id: 'proposalAnalysisProjectWithOwnerMax');
        $proposalAnalysis->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $proposalAnalysis->setProposal(proposal: $fixtures->getReference(name: 'proposalProjectWithOwner', class: Proposal::class));
        $proposalAnalysis->setState(state: 'FAVOURABLE');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:10');
        $proposalAnalysis->setCreatedAt(createdAt: $createdAt);
        $proposalAnalysis->setUpdatedAt(updatedAt: $createdAt);
    };
})();
