<?php

namespace Capco\AppBundle\DTO\Analytics;

use Capco\AppBundle\Enum\PlatformAnalyticsTrafficSourceType;
use Elastica\Multi\ResultSet;

class AnalyticsTrafficSources
{
    private function __construct(
        private readonly int $totalCount,
        /**
         * @var AnalyticsTrafficSource[]|iterable
         */
        private readonly iterable $sources
    ) {}

    public static function fromEs(ResultSet $multiSet): self
    {
        $totalCount = 0;
        $sources = [];

        foreach ($multiSet->getResultSets() as $type => $set) {
            if (PlatformAnalyticsTrafficSourceType::SEARCH_ENGINE === $type) {
                $count = $set->getAggregation(name: 'search_engine_entries')['value'];
                $totalCount += $count;
                $sources[] = AnalyticsTrafficSource::create(totalCount: $count, type: $type);
            } else {
                $count = $set->getTotalHits();
                $sources[] = AnalyticsTrafficSource::create(totalCount: $count, type: $type);
                $totalCount += $count;
            }
        }

        return new self(totalCount: $totalCount, sources: $sources);
    }

    public function getSources(): iterable
    {
        return $this->sources;
    }

    public function getTotalCount(): int
    {
        return $this->totalCount;
    }
}
