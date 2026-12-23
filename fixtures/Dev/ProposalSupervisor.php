<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalSupervisor;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposalSupervisor1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposalSupervisor->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:00:01'))->modify(modifier: '+ 18 days'));
        $proposalSupervisor->setUpdatedAt(updatedAt: (new DateTime(datetime: '2019-01-01 00:00:01'))->modify(modifier: '+ 18 days'));
    };

    yield 'proposalSupervisor2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposal110', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposalSupervisor->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:00:02'))->modify(modifier: '+ 18 days'));
        $proposalSupervisor->setUpdatedAt(updatedAt: (new DateTime(datetime: '2019-01-01 00:00:02'))->modify(modifier: '+ 18 days'));
    };

    yield 'proposalSupervisor3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposal111', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor2', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposalSupervisor->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:00:03'))->modify(modifier: '+ 18 days'));
        $proposalSupervisor->setUpdatedAt(updatedAt: (new DateTime(datetime: '2019-01-01 00:00:03'))->modify(modifier: '+ 18 days'));
    };

    yield 'proposalSupervisor4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposal112', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor2', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposalSupervisor->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:00:00'))->modify(modifier: '+ 18 days'));
        $proposalSupervisor->setUpdatedAt(updatedAt: (new DateTime(datetime: '2019-01-01 00:00:00'))->modify(modifier: '+ 18 days'));
    };

    yield 'proposalSupervisor5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposal113', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor2', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposalSupervisor->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:00:07'))->modify(modifier: '+ 18 days'));
        $proposalSupervisor->setUpdatedAt(updatedAt: (new DateTime(datetime: '2019-01-01 00:00:07'))->modify(modifier: '+ 18 days'));
    };

    yield 'proposalSupervisor6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposal114', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor2', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposalSupervisor->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:00:08'))->modify(modifier: '+ 18 days'));
        $proposalSupervisor->setUpdatedAt(updatedAt: (new DateTime(datetime: '2019-01-01 00:00:08'))->modify(modifier: '+ 18 days'));
    };

    yield 'proposalSupervisorIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userMaximeQA', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:01'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisorIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userMaximeQA', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:01'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisorIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userMaximeQA', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:01'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisorIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSpyl', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:04'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisorIdf5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSpyl', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:05'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisorIdf6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'proposalIdf6', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSpyl', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'user4', class: User::class));
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:06'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisor7' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:13'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisor8' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'assignedProposals122', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:14'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisor9' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'assignedProposals123', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:15'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisor10' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'assignedProposals124', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:16'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalSupervisor11' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSupervisor = new ProposalSupervisor(proposal: $fixtures->getReference(name: 'assignedProposals125', class: Proposal::class), supervisor: $fixtures->getReference(name: 'userSupervisor', class: User::class));

        yield $proposalSupervisor;
        $proposalSupervisor->setAssignedBy(assignedBy: $fixtures->getReference(name: 'userJean', class: User::class));
        $createdAt = (new DateTime(datetime: '2019-01-01 00:00:17'));
        $proposalSupervisor->setCreatedAt(createdAt: $createdAt);
        $proposalSupervisor->setUpdatedAt(updatedAt: $createdAt);
    };
})();
