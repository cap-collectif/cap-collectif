<?php

namespace Capco\AppBundle\Message;

final class ProposalModerationDecisionEmailMessage
{
    public function __construct(
        public readonly string $proposalId,
        public readonly string $publicationStatus,
        public readonly ?string $reason,
    ) {}
}
