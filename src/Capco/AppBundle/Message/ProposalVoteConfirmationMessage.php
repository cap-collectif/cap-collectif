<?php

declare(strict_types=1);

namespace Capco\AppBundle\Message;

class ProposalVoteConfirmationMessage
{
    public function __construct(public readonly int $voteId) {}
}
