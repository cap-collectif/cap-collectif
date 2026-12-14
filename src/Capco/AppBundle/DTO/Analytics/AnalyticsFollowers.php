<?php

namespace Capco\AppBundle\DTO\Analytics;

use Elastica\ResultSet;

class AnalyticsFollowers implements Aggregatable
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

        foreach ($set->getAggregation(name: 'followers')['buckets'] as $key => $document) {
            $documents[$key] = AggregatedResult::fromEs(response: $document);
        }

        return new self(totalCount: $set->getTotalHits(), values: $documents);
    }
}
