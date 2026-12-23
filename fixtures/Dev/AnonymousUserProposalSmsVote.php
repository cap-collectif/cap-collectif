<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AnonymousUserProposalSmsVote;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\CollectStep;

return (static function (): Generator {
    yield 'anonymousUserProposalSmsVoteConfirmed' => static function (PlatformFixtures $fixtures): Generator {
        $anonymousUserProposalSmsVote = new AnonymousUserProposalSmsVote();

        yield $anonymousUserProposalSmsVote;
        $anonymousUserProposalSmsVote->setId(id: 'anonUserProposalSmsVoteConfirmed');
        $anonymousUserProposalSmsVote->setStatus(status: 'APPROVED');
        $anonymousUserProposalSmsVote->setProposal(proposal: $fixtures->getReference(name: 'proposalSmsVote1', class: Proposal::class));
        $anonymousUserProposalSmsVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepSmsVoteIdf3', class: CollectStep::class));
        $anonymousUserProposalSmsVote->setPhone(phone: '+33611111111');
    };

    yield 'anonymousUserProposalSmsVotePending' => static function (PlatformFixtures $fixtures): Generator {
        $anonymousUserProposalSmsVote = new AnonymousUserProposalSmsVote();

        yield $anonymousUserProposalSmsVote;
        $anonymousUserProposalSmsVote->setId(id: 'anonymousUserProposalSmsVotePending');
        $anonymousUserProposalSmsVote->setStatus(status: 'PENDING');
        $anonymousUserProposalSmsVote->setProposal(proposal: $fixtures->getReference(name: 'proposalSmsVote1', class: Proposal::class));
        $anonymousUserProposalSmsVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstepSmsVoteIdf3', class: CollectStep::class));
        $anonymousUserProposalSmsVote->setPhone(phone: '+33611111111');
    };
})();
