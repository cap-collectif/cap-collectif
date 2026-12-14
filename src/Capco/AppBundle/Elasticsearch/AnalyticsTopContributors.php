<?php

namespace Capco\AppBundle\Elasticsearch;

use Capco\AppBundle\DTO\Analytics\AnalyticsContributor;
use Capco\UserBundle\Repository\UserRepository;
use Elastica\ResultSet;

class AnalyticsTopContributors
{
    private iterable $contributors = [];

    public function __construct(
        private readonly UserRepository $repository
    ) {}

    public function getContributors(): iterable
    {
        return $this->contributors;
    }

    public function fromEs(ResultSet $set): self
    {
        $contributions = [];

        foreach ($set->getAggregation(name: 'author')['buckets'] as $key => $bucket) {
            $contributions[$key] = [
                'contributorId' => $bucket['key'],
                'contributions' => $bucket['objectType']['buckets'],
            ];
        }
        $ids = [];

        foreach ($contributions as $key => $contribution2) {
            $ids[$key] = $contribution2['contributorId'];
        }
        $users = $this->repository->hydrateFromIdsOrdered(ids: $ids);

        $contributors = [];
        foreach ($contributions as $index => $contribution) {
            $contributors[] = isset($users[$index])
                ? (new AnalyticsContributor(user: $users[$index]))->fromEs(contributions: $contribution['contributions'])
                : null;
        }
        $this->contributors = $contributors;

        return $this;
    }
}
