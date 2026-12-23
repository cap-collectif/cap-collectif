<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalEvaluation;

return (static function (): Generator {
    yield 'proposalEvaluation1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalEvaluation = new ProposalEvaluation();

        yield $proposalEvaluation;
        $proposalEvaluation->setId(id: 'proposalEvaluation1');
        $proposalEvaluation->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
    };

    yield 'proposalEvaluation2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalEvaluation = new ProposalEvaluation();

        yield $proposalEvaluation;
        $proposalEvaluation->setId(id: 'proposalEvaluation2');
        $proposalEvaluation->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
    };

    yield 'proposalEvaluation3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalEvaluation = new ProposalEvaluation();

        yield $proposalEvaluation;
        $proposalEvaluation->setId(id: 'proposalEvaluation3');
        $proposalEvaluation->setProposal(proposal: $fixtures->getReference(name: 'proposal3', class: Proposal::class));
    };
})();
