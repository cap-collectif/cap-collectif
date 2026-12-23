<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalDecisionMaker;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposalDecisionMaker1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:01'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMaker2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposal110', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:02'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMaker3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposal111', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:03'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMaker4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposal112', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:04'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMaker5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposal113', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:05'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMaker6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposal114', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:06'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMaker7' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposal115', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:07'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMakerIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userSpyl', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:08'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMakerIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userSpyl', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:09'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMakerIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userSpyl', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:10'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMakerIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userMaximeQA', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:11'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMakerIdf5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userMaximeQA', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:12'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMakerIdf6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'proposalIdf6', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userMaximeQA', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:13'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMaker8' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:06'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionMaker9' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $fixtures->getReference(name: 'assignedProposals122', class: Proposal::class), decisionMaker: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));

        yield $proposalDecisionMaker;
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:06'));
        $proposalDecisionMaker->setCreatedAt(createdAt: $createdAt);
        $proposalDecisionMaker->setUpdatedAt(updatedAt: $createdAt);
    };
})();
