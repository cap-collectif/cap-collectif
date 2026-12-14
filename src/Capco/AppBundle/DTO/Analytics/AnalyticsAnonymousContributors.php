<?php

namespace Capco\AppBundle\DTO\Analytics;

use Elastica\ResultSet;

class AnalyticsAnonymousContributors implements Aggregatable
{
    use AggregatableTrait;

    private function __construct(int $totalCount, iterable $values)
    {
        $this->totalCount = $totalCount;
        $this->values = $values;
    }

    public static function fromEs(ResultSet $set): self
    {
        $documents = [];

        foreach ($set->getAggregation(name: 'anonymous_participations_per_interval')['buckets'] as $key => $document) {
            $documents[$key] = AggregatedResult::fromEs(
                response: $document,
                customAggregation: 'anonymous_participants_per_interval'
            );
        }

        return new self(totalCount: $set->getAggregation(name: 'anonymous_participants')['value'], values: $documents);
    }
}
