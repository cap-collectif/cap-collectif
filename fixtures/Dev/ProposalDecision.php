<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalDecision;
use Capco\AppBundle\Entity\Status;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposalDecision1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecision = new ProposalDecision(proposal: $fixtures->getReference(name: 'proposal113', class: Proposal::class));

        yield $proposalDecision;
        $proposalDecision->setId(id: 'proposalDecision1');
        $proposalDecision->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse17', class: OfficialResponse::class));
        $proposalDecision->setEstimatedCost(estimatedCost: 500);
        $proposalDecision->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));
        $proposalDecision->setIsApproved(isApproved: true);
        $proposalDecision->setState(state: 'DONE');
        $createdAt = (new DateTime(datetime: '2019-08-01 00:01:20'))->modify(modifier: '+ 18 days');
        $proposalDecision->setCreatedAt(createdAt: $createdAt);
        $proposalDecision->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecision2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecision = new ProposalDecision(proposal: $fixtures->getReference(name: 'proposal115', class: Proposal::class));

        yield $proposalDecision;
        $proposalDecision->setId(id: 'proposalDecision2');
        $proposalDecision->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse18', class: OfficialResponse::class));
        $proposalDecision->setEstimatedCost(estimatedCost: 500000);
        $proposalDecision->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));
        $proposalDecision->setIsApproved(isApproved: false);
        $proposalDecision->setState(state: 'DONE');
        $createdAt = (new DateTime(datetime: '2019-08-01 00:01:21'))->modify(modifier: '+ 18 days');
        $proposalDecision->setCreatedAt(createdAt: $createdAt);
        $proposalDecision->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecision3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecision = new ProposalDecision(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class));

        yield $proposalDecision;
        $proposalDecision->setId(id: 'proposalDecision3');
        $proposalDecision->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse19', class: OfficialResponse::class));
        $proposalDecision->setEstimatedCost(estimatedCost: 3200);
        $proposalDecision->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));
        $proposalDecision->setIsApproved(isApproved: true);
        $proposalDecision->setState(state: 'IN_PROGRESS');
        $createdAt = (new DateTime(datetime: '2019-08-03 00:01:21'));
        $proposalDecision->setCreatedAt(createdAt: $createdAt);
        $proposalDecision->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecision = new ProposalDecision(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));

        yield $proposalDecision;
        $proposalDecision->setId(id: 'proposalDecision4');
        $proposalDecision->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse20', class: OfficialResponse::class));
        $proposalDecision->setEstimatedCost(estimatedCost: 3200);
        $proposalDecision->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $proposalDecision->setIsApproved(isApproved: true);
        $proposalDecision->setState(state: 'DONE');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:01:22'));
        $proposalDecision->setCreatedAt(createdAt: $createdAt);
        $proposalDecision->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecision = new ProposalDecision(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));

        yield $proposalDecision;
        $proposalDecision->setId(id: 'proposalDecision5');
        $proposalDecision->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse21', class: OfficialResponse::class));
        $proposalDecision->setEstimatedCost(estimatedCost: 10000);
        $proposalDecision->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $proposalDecision->setIsApproved(isApproved: true);
        $proposalDecision->setState(state: 'IN_PROGRESS');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:01:24'));
        $proposalDecision->setCreatedAt(createdAt: $createdAt);
        $proposalDecision->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecisionIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecision = new ProposalDecision(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));

        yield $proposalDecision;
        $proposalDecision->setId(id: 'proposalDecision6');
        $proposalDecision->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse22', class: OfficialResponse::class));
        $proposalDecision->setEstimatedCost(estimatedCost: 0);
        $proposalDecision->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $proposalDecision->setRefusedReason(refusedReason: $fixtures->getReference(name: 'statusIdfAnalyse3', class: Status::class));
        $proposalDecision->setIsApproved(isApproved: false);
        $proposalDecision->setState(state: 'DONE');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:01:25'));
        $proposalDecision->setCreatedAt(createdAt: $createdAt);
        $proposalDecision->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalDecision4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDecision = new ProposalDecision(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class));

        yield $proposalDecision;
        $proposalDecision->setId(id: 'proposalDecision7');
        $proposalDecision->setOfficialResponse(officialResponse: $fixtures->getReference(name: 'officialResponse23', class: OfficialResponse::class));
        $proposalDecision->setEstimatedCost(estimatedCost: 3200);
        $proposalDecision->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));
        $proposalDecision->setIsApproved(isApproved: true);
        $proposalDecision->setState(state: 'DONE');
        $createdAt = (new DateTime(datetime: '2020-01-01 00:00:07'));
        $proposalDecision->setCreatedAt(createdAt: $createdAt);
        $proposalDecision->setUpdatedAt(updatedAt: $createdAt);
    };
})();
