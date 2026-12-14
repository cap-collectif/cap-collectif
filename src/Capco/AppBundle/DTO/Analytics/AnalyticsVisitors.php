<?php

namespace Capco\AppBundle\DTO\Analytics;

use Elastica\ResultSet;

class AnalyticsVisitors implements Aggregatable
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

        foreach ($set->getAggregation(name: 'visitors_per_interval')['buckets'] as $key => $document) {
            $documents[$key] = AggregatedResult::fromEs(
                response: $document,
                customAggregation: 'unique_visitors_per_interval'
            );
        }

        $total = array_reduce(
            array: $documents,
            callback: fn (?int $totalCountSum, AggregatedResult $item) => $totalCountSum + $item->getTotalCount()
        );

        return new self(totalCount: $total ?? 0, values: $documents);
    }
}
