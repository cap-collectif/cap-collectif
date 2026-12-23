<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'qaPcvPetitionThresholdExceeded' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCollectVote = new ProposalCollectVote();

        yield $proposalCollectVote;
        $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'qaPetitionThresholdExceeded', class: Proposal::class));
        $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: CollectStep::class));
        $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposalCollectVote->setPublishedAt(publishedAt: new DateTime(datetime: '2026-06-03 09:00:00'));
        $proposalCollectVote->setCreatedAt(createdAt: new DateTime(datetime: '2026-06-03 09:00:00'));
    };
})();
