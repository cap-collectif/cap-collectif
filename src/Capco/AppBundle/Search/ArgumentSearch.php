<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Model\Argumentable;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\UserBundle\Entity\User;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Term;
use Elastica\ResultSet;

class ArgumentSearch extends Search
{
    public function __construct(
        Index $index,
        private readonly ArgumentRepository $argumentRepository
    ) {
        parent::__construct(index: $index);
        $this->type = 'argument';
    }

    public function getArgumentsByUserIds(?User $viewer, array $keys): array
    {
        $client = $this->index->getClient();
        $globalQuery = new \Elastica\Multi\Search(client: $client);

        foreach ($keys as $key) {
            $boolQuery = new BoolQuery();
            $boolQuery->addFilter(
                filter: new Term(term: ['author.id' => ['value' => $key['user']->getId()]])
            );

            [
                $cursor,
                $field,
                $direction,
                $limit,
                $includeUnpublished,
                $includeTrashed,
                $aclDisabled,
            ] = [
                $key['args']->offsetGet('after'),
                $key['args']->offsetGet('orderBy')['field'] ?? 'createdAt',
                $key['args']->offsetGet('orderBy')['direction'] ?? 'DESC',
                $key['args']->offsetGet('first'),
                $key['args']->offsetGet('includeUnpublished') ?? false,
                $key['args']->offsetGet('includeTrashed') ?? false,
                $key['args']->offsetGet('aclDisabled') ?? false,
            ];

            if (!$aclDisabled) {
                $this->getFiltersForProjectViewerCanSee(projectPath: 'project', viewer: $viewer);
            }

            $boolQuery
                ->addMustNot(args: new Term(term: ['published' => ['value' => false]]))
                ->addMustNot(args: new Query\Exists(field: 'comment'))
                ->addMustNot(args: new Term(term: ['draft' => ['value' => true]]))
            ;

            if (!$includeTrashed) {
                $boolQuery->addMustNot(args: new Query\Exists(field: 'trashedAt'));
            }

            if (!$includeUnpublished) {
                $boolQuery->addFilter(filter: new Term(term: ['published' => ['value' => true]]));
            }

            $query = new Query(query: $boolQuery);
            $query->setTrackTotalHits(trackTotalHits: true);

            $order = [
                self::getSortField(field: $field) => ['order' => $direction],
            ];
            $this->setSortWithId(query: $query, sortArgs: $order);

            self::applyLimit(query: $query, limit: $limit);

            $this->applyCursor(query: $query, cursor: $cursor);
            $this->addObjectTypeFilter(query: $query, type: $this->type);
            $searchQuery = $this->index->createSearch(query: $query);
            $globalQuery->addSearch(search: $searchQuery);
        }

        $responses = $globalQuery->search();
        $results = [];
        $resultSets = $responses->getResultSets();
        foreach ($resultSets as $resultSet) {
            $results[] = $this->getData(cursors: $this->getCursors(resultSet: $resultSet), response: $resultSet);
        }

        return $results;
    }

    public function searchArguments(
        Argumentable $argumentable,
        int $limit,
        ?array $orderBy,
        ?array $filters,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $query = new Query(query: self::createFilteredQuery(argumentable: $argumentable, filters: $filters));
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $this->sortQuery(query: $query, orderBy: $orderBy);
        self::applyLimit(query: $query, limit: $limit);
        $this->applyCursor(query: $query, cursor: $cursor);

        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    private function getData(array $cursors, ResultSet $response): ElasticsearchPaginatedResult
    {
        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->argumentRepository, resultSet: $response),
            cursors: $cursors,
            totalCount: $response->getTotalHits()
        );
    }

    /**
     * @param null|array<string, mixed> $orderBy
     */
    private function sortQuery(Query $query, ?array $orderBy): Query
    {
        if ($orderBy) {
            $this->setSortWithId(query: $query, sortArgs: [
                $orderBy['field'] => ['order' => $orderBy['direction']],
            ]);
        }

        return $query;
    }

    private static function getSortField(?string $field): string
    {
        if (null === $field) {
            return 'createdAt';
        }

        return match ($field) {
            'PUBLISHED_AT' => 'publishedAt',
            default => 'createdAt',
        };
    }

    private static function applyLimit(Query $query, int $limit): Query
    {
        return $query->setSize(size: $limit + 1);
    }

    /**
     * @param null|array<string, mixed> $filters
     */
    private static function createFilteredQuery(
        Argumentable $argumentable,
        ?array $filters
    ): BoolQuery {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(filter: new Term(term: ['objectType' => 'argument']));
        $boolQuery->addFilter(filter: self::getArgumentableFilter(argumentable: $argumentable));

        if ($filters) {
            if (isset($filters['isTrashed'])) {
                $boolQuery->addFilter(filter: new Term(term: ['trashed' => $filters['isTrashed']]));
            }
            if (isset($filters['voteType'])) {
                $boolQuery->addFilter(filter: new Term(term: ['voteType' => $filters['voteType']]));
            }
        }

        return $boolQuery;
    }

    private static function getArgumentableFilter(Argumentable $argumentable): Term
    {
        return new Term(term: [
            self::getArgumentableType(argumentable: $argumentable) . '.id' => $argumentable->getId(),
        ]);
    }

    private static function getArgumentableType(Argumentable $argumentable): string
    {
        if ($argumentable instanceof Opinion) {
            return 'opinion';
        }
        if ($argumentable instanceof OpinionVersion) {
            return 'opinionVersion';
        }

        throw new \Exception(message: 'unknown argumentable type of entity ' . $argumentable->getId());
    }
}
