<?php

declare(strict_types=1);

namespace Capco\AppBundle\Message;

final class PublishAccountContributions
{
    /** @param array<string, true> $contributionKeys */
    public function __construct(
        public readonly string $userId,
        public readonly ?string $proposalId = null,
        public readonly array $contributionKeys = [],
    ) {}
}
