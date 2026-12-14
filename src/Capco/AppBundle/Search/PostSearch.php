<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\PostAffiliation;
use Capco\AppBundle\Enum\PostOrderField;
use Capco\AppBundle\Repository\PostRepository;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Term;

class PostSearch extends Search
{
    public function __construct(
        Index $index,
        private readonly PostRepository $postRepository
    ) {
        parent::__construct(index: $index);
        $this->type = 'post';
    }

    public function getUserPostsPaginated(
        Author $author,
        int $limit,
        array $affiliations = [],
        ?string $cursor = null,
        ?string $searchQuery = null,
        string $orderByField = PostOrderField::UPDATED_AT,
        string $orderByDirection = OrderDirection::DESC
    ): ElasticsearchPaginatedResult {
        $boolQuery = new BoolQuery();

        if ($searchQuery) {
            $queryString = new Query\MultiMatch();
            $queryString->setQuery(query: $searchQuery);
            $queryString->setFields(fields: ['title', 'body', 'abstract']);
            $boolQuery->addMust(args: $queryString);
        }

        if ($affiliations && \in_array(needle: PostAffiliation::OWNER, haystack: $affiliations, strict: true)) {
            $boolQuery->addFilter(filter: new Term(term: ['owner.id' => $author->getId()]));
        }

        $query = new Query(query: $boolQuery);

        if ($orderByField && $orderByDirection) {
            $query->addSort(sort: $this->getUserSort(field: $orderByField, direction: $orderByDirection));
        }

        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id'])->setSize(size: $limit);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);

        $cursors = $this->getCursors(resultSet: $resultSet);
        $posts = $this->getHydratedResultsFromResultSet(repository: $this->postRepository, resultSet: $resultSet);

        return new ElasticsearchPaginatedResult(entities: $posts, cursors: $cursors, totalCount: $resultSet->getTotalHits());
    }

    private function getUserSort($field, $direction): array
    {
        $sortField = match ($field) {
            PostOrderField::UPDATED_AT => PostOrderField::SORT_FIELD[PostOrderField::UPDATED_AT],
            PostOrderField::CREATED_AT => PostOrderField::SORT_FIELD[PostOrderField::CREATED_AT],
            default => throw new \RuntimeException(message: "Unknown order: {$field}"),
        };

        return [$sortField => ['order' => $direction], 'id' => new \stdClass()];
    }
}
