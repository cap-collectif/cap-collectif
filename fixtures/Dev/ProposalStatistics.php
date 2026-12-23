<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalStatistics;

return (static function (): Generator {
    yield 'ps1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalStatistics = new ProposalStatistics();

        yield $proposalStatistics;
        $proposalStatistics->setProposal(proposal: $fixtures->getReference(name: 'proposal109', class: Proposal::class));
        $proposalStatistics->setNbrOfMessagesSentToAuthor(nbrOfMessagesSentToAuthor: 1);
    };
})();
