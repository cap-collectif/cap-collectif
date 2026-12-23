<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalyst;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposalAnalyst1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:01'))->modify(modifier: '+ 16 days');
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst2', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:02'))->modify(modifier: '+ 16 days');
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposal111', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:03'))->modify(modifier: '+ 15 days');
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposal110', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst2', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:05'))->modify(modifier: '+ 13 days');
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposal115', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:07'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Agui' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAgui', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:01'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Vincent' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'userVincent', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:02'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Omar' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'userOmar', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:03'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Theo' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'userTheo', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:04'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Jpec' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'userJpec', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:05'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Maxime' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'userMaxime', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:06'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Admin' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'user666', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:05'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Myriam' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'userMyriam', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:05'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf1Mickael' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), analyst: $fixtures->getReference(name: 'userMickael', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:05'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf2Theo' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class), analyst: $fixtures->getReference(name: 'userTheo', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:07'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf2Jpec' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class), analyst: $fixtures->getReference(name: 'userJpec', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:08'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf3Mickael' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class), analyst: $fixtures->getReference(name: 'userMickael', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:09'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf3Theo' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class), analyst: $fixtures->getReference(name: 'userTheo', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:10'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf3Maxime' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class), analyst: $fixtures->getReference(name: 'userMaxime', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:11'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf4Omar' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class), analyst: $fixtures->getReference(name: 'userOmar', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:12'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf4Maxime' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class), analyst: $fixtures->getReference(name: 'userMaxime', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:21'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf4Juan' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class), analyst: $fixtures->getReference(name: 'userJean', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:21'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf5Maxime' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class), analyst: $fixtures->getReference(name: 'userMaxime', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:13'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf5Theo' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class), analyst: $fixtures->getReference(name: 'userTheo', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:14'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf5Vincent' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class), analyst: $fixtures->getReference(name: 'userVincent', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:13'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf6Maxime' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf6', class: Proposal::class), analyst: $fixtures->getReference(name: 'userMaxime', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:15'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf6Agui' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf6', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAgui', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:16'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalystIdf6Jpec' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposalIdf6', class: Proposal::class), analyst: $fixtures->getReference(name: 'userJpec', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:17'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst8' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class), analyst: $fixtures->getReference(name: 'user26', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:05:15'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class), analyst: $fixtures->getReference(name: 'userSupervisor', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:05:17'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst7' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'assignedProposals122', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:19'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst9' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'assignedProposals124', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:23'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst10' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'assignedProposals125', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:25'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst11' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'assignedProposals126', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:27'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst12' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class), analyst: $fixtures->getReference(name: 'userSupervisor2', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:27'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAnalyst13' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalyst = new ProposalAnalyst(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class), analyst: $fixtures->getReference(name: 'userAnalyst', class: User::class));

        yield $proposalAnalyst;
        $proposalAnalyst->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:27'));
        $proposalAnalyst->setCreatedAt(createdAt: $createdAt);
        $proposalAnalyst->setUpdatedAt(updatedAt: $createdAt);
    };
})();
