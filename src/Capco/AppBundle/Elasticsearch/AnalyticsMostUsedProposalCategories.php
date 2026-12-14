<?php

namespace Capco\AppBundle\Elasticsearch;

use Capco\AppBundle\DTO\Analytics\AnalyticsUsedProposalCategory;
use Capco\AppBundle\Repository\ProposalCategoryRepository;
use Elastica\ResultSet;

class AnalyticsMostUsedProposalCategories
{
    private iterable $values = [];
    private int $totalCount = 0;

    public function __construct(
        private readonly ProposalCategoryRepository $repository
    ) {}

    public function getTotalCount(): int
    {
        return $this->totalCount;
    }

    public function getValues(): iterable
    {
        return $this->values;
    }

    public function fromEs(ResultSet $set): self
    {
        $categories = [];

        foreach ($set->getAggregation(name: 'most_used_proposal_categories')['buckets'] as $key => $bucket) {
            $categories[$key] = [
                'id' => $bucket['key'],
                'doc_count' => $bucket['doc_count'],
            ];
        }
        $this->totalCount = array_reduce(
            array: $categories,
            callback: static fn (int $acc, array $category) => $acc + $category['doc_count'],
            initial: 0
        );
        $ids = [];

        foreach ($categories as $key => $category2) {
            $ids[$key] = $category2['id'];
        }
        $categoriesFromDb = $this->repository->hydrateFromIdsOrdered(ids: $ids);

        $values = [];
        foreach ($categories as $index => $category) {
            $values[] = isset($categoriesFromDb[$index])
                ? new AnalyticsUsedProposalCategory(category: $categoriesFromDb[$index], totalCount: $category['doc_count'])
                : null;
        }
        $this->values = $values;

        return $this;
    }
}
