<?php

namespace Capco\AppBundle\DTO\Analytics;

class AnalyticsContributorContribution
{
    private function __construct(
        private readonly string $type,
        private readonly int $totalCount
    ) {}

    /**
     * @param array<string, mixed> $document
     */
    public static function fromEs(array $document): self
    {
        return new self(type: $document['key'], totalCount: $document['doc_count']);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTotalCount(): int
    {
        return $this->totalCount;
    }
}
