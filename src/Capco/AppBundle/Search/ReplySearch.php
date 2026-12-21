<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ReplyOrderField;
use Capco\AppBundle\Repository\ReplyRepository;
use Elastica\Aggregation\Cardinality;
use Elastica\Aggregation\Terms as AggregationTerms;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Term;
use Elastica\ResultSet;

class ReplySearch extends Search
{
    public function __construct(
        Index $index,
        private readonly ReplyRepository $replyRepository
    ) {
        parent::__construct(index: $index);
        $this->type = 'reply';
    }

    public function getRepliesByStep(
        string $stepId,
        array $filters,
        int $limit,
        ?string $cursor
    ): ElasticsearchPaginatedResult {
        $boolQuery = (new BoolQuery())->addFilter(filter: new Term(term: ['step.id' => $stepId]));
        $boolQuery->addFilter(filter: new Term(term: ['completionStatus' => ContributionCompletionStatus::COMPLETED]));

        foreach ($filters as $key => $filter) {
            $boolQuery->addFilter(filter: new Term(term: [$key => $filter]));
        }

        $query = new Query(query: $boolQuery);
        $query->setSort(sortArgs: ['createdAt' => 'DESC', 'id' => new \stdClass()]);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id', 'objectType'])->setSize(size: $limit);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        $replies = $this->getRepliesHydratedResults(set: $resultSet);

        return new ElasticsearchPaginatedResult(entities: $replies, cursors: $cursors, totalCount: $resultSet->getTotalHits());
    }

    public function getAdminRepliesByStep(
        string $stepId,
        array $filtersStatus,
        int $limit,
        ?string $cursor,
        ?string $term = null,
        ?array $orderBy = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = (new BoolQuery())->addFilter(filter: new Term(term: ['step.id' => $stepId]));
        $boolQuery->addFilter(filter: new Term(term: ['completionStatus' => ContributionCompletionStatus::COMPLETED]));

        if ($filtersStatus) {
            $filterBoolQuery = new BoolQuery();
            foreach ($filtersStatus as $filter) {
                $filterBoolQuery->addShould(args: new Term(term: ['replyStatus' => $filter]));
            }
            $boolQuery->addFilter(filter: $filterBoolQuery);
        }

        $query = new Query(query: $boolQuery);
        $this->handleSort(query: $query, orderBy: $orderBy);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id', 'objectType'])->setSize(size: $limit);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        $replies = $this->getRepliesHydratedResults(set: $resultSet, term: $term);

        $totalCount = $term ? \count(value: $replies) : $resultSet->getTotalHits();

        return new ElasticsearchPaginatedResult(entities: $replies, cursors: $cursors, totalCount: $totalCount);
    }

    public function countQuestionnaireParticipants(string $stepId): int
    {
        $boolQuery = (new BoolQuery())
            ->addFilter(filter: new Term(term: ['step.id' => $stepId]))
            ->addFilter(filter: new Term(term: ['draft' => false]))
            ->addFilter(filter: new Term(term: ['published' => true]))
            ->addFilter(filter: new Term(term: ['completionStatus' => 'COMPLETED']))
        ;

        $query = new Query(query: $boolQuery);

        $this->addObjectTypeFilter(query: $query, type: 'reply');

        $query
            ->setSource(params: ['id'])
            ->setSize(size: 0)
            ->setTrackTotalHits(trackTotalHits: true)
        ;

        $authenticatedParticipantsAggs = new Cardinality(name: 'authenticatedParticipants');
        $authenticatedParticipantsAggs->setField(field: 'author.id');
        $query->addAggregation(agg: $authenticatedParticipantsAggs);

        $allParticipantsAggs = new AggregationTerms(name: 'allParticipants');
        $allParticipantsAggs->setField(field: 'replyType');
        $query->addAggregation(agg: $allParticipantsAggs);

        $resultSet = $this->index->search(query: $query);
        $authenticatedParticipants = $resultSet->getAggregation(name: 'authenticatedParticipants');
        $allParticipants = $resultSet->getAggregation(name: 'allParticipants');

        $anonymousParticipantsCount = 0;
        foreach ($allParticipants['buckets'] as $bucket) {
            if ('replyAnonymous' === $bucket['key']) {
                $anonymousParticipantsCount = $bucket['doc_count'];
            }
        }

        return $authenticatedParticipants['value'] + $anonymousParticipantsCount;
    }

    public function getRepliesHydratedResults(ResultSet $set, ?string $term = null): array
    {
        $informations = [];

        foreach ($set->getResults() as $key => $result) {
            $informations[$key] = [
                'id' => $result->getDocument()->get(key: 'id'),
                'objectType' => $result->getDocument()->get(key: 'objectType'),
                'geoip' => $result->getDocument()->has(key: 'geoip')
                    ? $result->getDocument()->get(key: 'geoip')
                    : null,
            ];
        }
        $ids = [];

        foreach ($informations as $key => $information2) {
            $ids[$key] = $information2['id'];
        }

        $mappedInformations = [];

        foreach ($informations as $key => $information2) {
            $mappedInformations[$key] = $information2['objectType'];
        }

        $types = array_unique(
            array: $mappedInformations
        );
        $map = [];
        foreach ($types as $type) {
            $typeInformations = array_filter(
                array: $informations,
                callback: static fn (array $information) => $information['objectType'] === $type
            );
            $typeIds = [];

            foreach ($typeInformations as $key => $information2) {
                $typeIds[$key] = $information2['id'];
            }
            $map[$type] = $typeIds;
        }
        // We can't use findById because we would lost the correct order given by ES
        // https://stackoverflow.com/questions/28563738/symfony-2-doctrine-find-by-ordered-array-of-id/28578750
        $results = [];
        foreach ($map as $objectIds) {
            $results = $term
                ? $this->replyRepository->hydrateFromIdsByTerm(ids: $objectIds, term: $term)
                : $this->replyRepository->hydrateFromIds(ids: $objectIds);
        }

        // We have to restore the correct order of ids, because Doctrine has lost it, see:
        // https://stackoverflow.com/questions/28563738/symfony-2-doctrine-find-by-ordered-array-of-id/28578750
        usort(array: $results, callback: static fn ($a, $b) => array_search(needle: $a->getId(), haystack: $ids, strict: false) <=> array_search(needle: $b->getId(), haystack: $ids, strict: false));

        $this->addGeoIpData(results: $results, informations: $informations);

        return $results;
    }

    /**
     * @param null|array<string, mixed> $orderBy
     */
    private function handleSort(Query &$query, ?array $orderBy = null): void
    {
        if (!$orderBy) {
            $query->setSort(sortArgs: ['createdAt' => 'DESC', 'id' => new \stdClass()]);

            return;
        }
        $field = ReplyOrderField::SORT_FIELD[$orderBy['field']];
        $query->setSort(sortArgs: [$field => $orderBy['direction'], 'id' => new \stdClass()]);
    }
}
