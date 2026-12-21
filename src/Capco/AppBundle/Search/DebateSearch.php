<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Repository\Debate\DebateAnonymousArgumentRepository;
use Capco\AppBundle\Repository\DebateArgumentRepository;
use Capco\UserBundle\Entity\User;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Term;
use Elastica\ResultSet;

class DebateSearch extends Search
{
    public function __construct(
        Index $index,
        private readonly DebateArgumentRepository $debateArgumentRepository,
        private readonly DebateAnonymousArgumentRepository $debateAnonymousArgumentRepository
    ) {
        parent::__construct(index: $index);
    }

    public function searchDebateArguments(
        Debate $debate,
        int $limit,
        ?array $orderBy,
        ?array $filters,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = self::createDebateArgumentsFilteredQuery(debate: $debate, filters: $filters);

        $query = new Query(query: $boolQuery);
        $query = $this->sortQuery(query: $query, orderBy: $orderBy);
        if ($limit) {
            $query->setSize(size: $limit);
        }
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    public function searchUserArguments(
        User $user,
        int $limit,
        ?array $orderBy,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = self::createUserArgumentsFilteredQuery(author: $user);

        $query = new Query(query: $boolQuery);
        $query = $this->sortQuery(query: $query, orderBy: $orderBy);
        if ($limit) {
            $query->setSize(size: $limit + 1);
        }
        $this->applyCursor(query: $query, cursor: $cursor);

        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    /**
     * @param null|array<string, mixed> $orderBy
     */
    private function sortQuery(Query $query, ?array $orderBy): Query
    {
        if ($orderBy) {
            $field = match ($orderBy['field']) {
                'votesCount' => 'votesCount',
                'CREATED_AT' => 'createdAt',
                default => 'publishedAt',
            };
            $this->setSortWithId(query: $query, sortArgs: [
                $field => ['order' => $orderBy['direction']],
            ]);
        }

        return $query;
    }

    private function getData(array $cursors, ResultSet $response): ElasticsearchPaginatedResult
    {
        $hydratedResults = $this->getHydratedResultsFromRepositories(
            repositories: [
                DebateArgument::getElasticsearchTypeName() => $this->debateArgumentRepository,
                DebateAnonymousArgument::getElasticsearchTypeName() => $this->debateAnonymousArgumentRepository,
            ],
            set: $response
        );

        $informations = [];

        foreach ($response->getResults() as $key => $result) {
            $informations[$key] = [
                'id' => $result->getDocument()->get(key: 'id'),
                'objectType' => $result->getDocument()->get(key: 'objectType'),
                'geoip' => $result->getDocument()->has(key: 'geoip')
                    ? $result->getDocument()->get(key: 'geoip')
                    : null,
            ];
        }
        $this->addGeoIpData(results: $hydratedResults, informations: $informations);

        return new ElasticsearchPaginatedResult(
            entities: $hydratedResults,
            cursors: $cursors,
            totalCount: $response->getTotalHits()
        );
    }

    /**
     * @param null|array<string, mixed> $filters
     */
    private static function createDebateArgumentsFilteredQuery(
        Debate $debate,
        ?array $filters
    ): BoolQuery {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(
            filter: new Query\Terms(field: 'objectType', terms: ['debateArgument', 'debateAnonymousArgument'])
        );
        $boolQuery->addFilter(filter: new Term(term: ['debate.id' => $debate->getId()]));
        if ($filters) {
            if (isset($filters['isPublished'])) {
                $boolQuery->addFilter(filter: new Term(term: ['published' => $filters['isPublished']]));
            }
            if (isset($filters['isTrashed'])) {
                $boolQuery->addFilter(filter: new Term(term: ['trashed' => $filters['isTrashed']]));
            }
            if (isset($filters['value'])) {
                $boolQuery->addFilter(filter: new Term(term: ['voteType' => $filters['value']]));
            }
        }

        return $boolQuery;
    }

    private static function createUserArgumentsFilteredQuery(User $author): BoolQuery
    {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(filter: new Term(term: ['objectType' => 'debateArgument']));
        $boolQuery->addFilter(filter: new Term(term: ['author.id' => $author->getId()]));
        $boolQuery->addFilter(filter: new Term(term: ['published' => true]));
        $boolQuery->addFilter(filter: new Term(term: ['trashed' => false]));

        return $boolQuery;
    }
}
