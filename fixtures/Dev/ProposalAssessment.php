<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAssessment;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposalAssessment1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment1');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor', class: User::class));
        $proposalAssessment->setState(state: 'IN_PROGRESS');
        $proposalAssessment->setBody(body: null);
        $proposalAssessment->setEstimatedCost(estimatedCost: null);
        $proposalAssessment->setOfficialResponse(officialResponse: null);
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:03'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:00:03'));
    };

    yield 'proposalAssessment2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposal111', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment2');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor2', class: User::class));
        $proposalAssessment->setState(state: 'IN_PROGRESS');
        $proposalAssessment->setBody(body: 'Après étude de la proposition, mon avis s\'avère être favorable la concernant.');
        $proposalAssessment->setEstimatedCost(estimatedCost: 1000);
        $proposalAssessment->setOfficialResponse(officialResponse: null);
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 01:00:03'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 01:00:03'));
    };

    yield 'proposalAssessment3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposal113', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment3');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor2', class: User::class));
        $proposalAssessment->setState(state: 'FAVOURABLE');
        $proposalAssessment->setBody(body: 'Je suis favorable à la proposition, l\'idée me semble réalisable et tout à fait réaliste.');
        $proposalAssessment->setEstimatedCost(estimatedCost: 1000);
        $proposalAssessment->setOfficialResponse(officialResponse: 'Réponse officielle après analyse. Favorable.');
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:06'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:00:06'));
    };

    yield 'proposalAssessment4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposal114', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment4');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor2', class: User::class));
        $proposalAssessment->setState(state: 'IN_PROGRESS');
        $proposalAssessment->setBody(body: 'Je n\'ai pas encore fini de rédiger mon avis, c\'est donc en cours.');
        $proposalAssessment->setEstimatedCost(estimatedCost: 1000);
        $proposalAssessment->setOfficialResponse(officialResponse: null);
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:05:06'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:05:06'));
    };

    yield 'proposalAssessment5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposal112', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment5');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor2', class: User::class));
        $proposalAssessment->setState(state: 'FAVOURABLE');
        $proposalAssessment->setBody(body: 'Je trouve cette proposition très intéressante.');
        $proposalAssessment->setEstimatedCost(estimatedCost: 10000);
        $proposalAssessment->setOfficialResponse(officialResponse: 'En vertu de l\'article 49 alinéa 3, ce projet aboutira.');
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:08'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:00:08'));
    };

    yield 'proposalAssessment6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposal110', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment6');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userDecisionMaker', class: User::class));
        $proposalAssessment->setState(state: 'UNFAVOURABLE');
        $proposalAssessment->setBody(body: 'Je trouve cette proposition pas très intéressante.');
        $proposalAssessment->setEstimatedCost(estimatedCost: 10000);
        $proposalAssessment->setOfficialResponse(officialResponse: 'En vertu de l\'article 49 alinéa 3, ce projet aboutira pas.');
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:09'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:00:09'));
    };

    yield 'proposalAssessmentIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessmentIdf1');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userMaximeQA', class: User::class));
        $proposalAssessment->setState(state: 'FAVOURABLE');
        $proposalAssessment->setBody(body: 'Je trouve cette proposition très intéressante.');
        $proposalAssessment->setEstimatedCost(estimatedCost: 10000);
        $proposalAssessment->setOfficialResponse(officialResponse: 'En vertu de l\'article 49 alinéa 3, ce projet aboutira.');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:10');
        $proposalAssessment->setCreatedAt(createdAt: $createdAt);
        $proposalAssessment->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAssessmentIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessmentIdf2');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userMaximeQA', class: User::class));
        $proposalAssessment->setState(state: 'UNFAVOURABLE');
        $proposalAssessment->setBody(body: 'Je trouve cette proposition nulle.');
        $proposalAssessment->setEstimatedCost(estimatedCost: 10000);
        $proposalAssessment->setOfficialResponse(officialResponse: 'Nous ne pouvons accepter votre proposition d\'association.');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:11');
        $proposalAssessment->setCreatedAt(createdAt: $createdAt);
        $proposalAssessment->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAssessmentIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessmentIdf3');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userMaximeQA', class: User::class));
        $proposalAssessment->setState(state: 'UNFAVOURABLE');
        $proposalAssessment->setBody(body: 'Je trouve cette proposition vraiment nulle.');
        $proposalAssessment->setEstimatedCost(estimatedCost: 10);
        $proposalAssessment->setOfficialResponse(officialResponse: 'Nous ne pouvons vraiment pas accepter votre proposition d\'association.');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:12');
        $proposalAssessment->setCreatedAt(createdAt: $createdAt);
        $proposalAssessment->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalAssessment7' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'assignedProposals121', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment7');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor', class: User::class));
        $proposalAssessment->setState(state: 'TOO_LATE');
        $proposalAssessment->setBody(body: 'I think, this proposal is a good .../.');
        $proposalAssessment->setEstimatedCost(estimatedCost: null);
        $proposalAssessment->setOfficialResponse(officialResponse: null);
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:13'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:00:13'));
    };

    yield 'proposalAssessment8' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'assignedProposals123', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment8');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor', class: User::class));
        $proposalAssessment->setState(state: 'UNFAVOURABLE');
        $proposalAssessment->setBody(body: 'The worst proposal ever');
        $proposalAssessment->setEstimatedCost(estimatedCost: null);
        $proposalAssessment->setOfficialResponse(officialResponse: null);
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:14'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:00:14'));
    };

    yield 'proposalAssessment9' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAssessment = new ProposalAssessment(proposal: $fixtures->getReference(name: 'assignedProposals124', class: Proposal::class));

        yield $proposalAssessment;
        $proposalAssessment->setId(id: 'proposalAssessment9');
        $proposalAssessment->setUpdatedBy(updatedBy: $fixtures->getReference(name: 'userSupervisor', class: User::class));
        $proposalAssessment->setState(state: 'FAVOURABLE');
        $proposalAssessment->setBody(body: 'It ok');
        $proposalAssessment->setEstimatedCost(estimatedCost: null);
        $proposalAssessment->setOfficialResponse(officialResponse: null);
        $proposalAssessment->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:15'));
        $proposalAssessment->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:00:15'));
    };
})();
