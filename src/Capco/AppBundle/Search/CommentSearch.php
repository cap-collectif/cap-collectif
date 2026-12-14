<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Repository\CommentRepository;
use Capco\UserBundle\Entity\User;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Exists;
use Elastica\Query\Term;
use Elastica\ResultSet;

class CommentSearch extends Search
{
    public function __construct(
        Index $index,
        private readonly CommentRepository $commentRepository
    ) {
        parent::__construct(index: $index);
        $this->type = 'comment';
        $this->index = $index;
    }

    public function getCommentsByAuthorViewerCanSee(
        User $author,
        User $viewer,
        int $limit = 100,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $query = $this->createCommentsByAuthorViewerCanSeeQuery(author: $author, viewer: $viewer);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    public function getPublicCommentsByAuthor(
        User $author,
        int $limit = 100,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $query = $this->createPublicCommentsByAuthorQuery(author: $author);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    public function getCommentsByUser(
        User $user,
        int $limit = 100,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $query = $this->createCommentsByUserQuery(user: $user);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    private function getData(array $cursors, ResultSet $response): ElasticsearchPaginatedResult
    {
        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->commentRepository, resultSet: $response),
            cursors: $cursors,
            totalCount: $response->getTotalHits()
        );
    }

    private function createCommentsByUserQuery(User $user): Query
    {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Term(term: ['published' => ['value' => true]]))
            ->addFilter(filter: new Term(term: ['author.id' => ['value' => $user->getId()]]))
        ;
        $query = new Query(query: $boolQuery);
        $query->addSort(sort: ['createdAt' => ['order' => 'DESC'], 'id' => new \stdClass()]);

        return $query;
    }

    private function createPublicCommentsByAuthorQuery(User $author): Query
    {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(
            filter: (new BoolQuery())
                ->addShould(args: (new BoolQuery())->addMustNot(args: new Exists(field: 'proposal')))
                ->addShould(
                    args: (new BoolQuery())
                        ->addFilter(
                            filter: new Term(term: [
                                'proposal.project.visibility' => [
                                    'value' => ProjectVisibilityMode::VISIBILITY_PUBLIC,
                                ],
                            ])
                        )
                        ->addFilter(filter: new Term(term: ['proposal.visible' => ['value' => true]]))
                )
        );
        $boolQuery
            ->addFilter(filter: new Term(term: ['published' => ['value' => true]]))
            ->addFilter(filter: new Term(term: ['author.id' => ['value' => $author->getId()]]))
        ;

        $boolQuery->addMustNot(args: new Exists(field: 'trashedStatus'));
        $query = new Query(query: $boolQuery);
        $query->addSort(sort: ['createdAt' => ['order' => 'DESC'], 'id' => new \stdClass()]);

        return $query;
    }

    private function createCommentsByAuthorViewerCanSeeQuery(User $author, User $viewer): Query
    {
        $boolQuery = new BoolQuery();
        $conditions = [
            new Term(term: ['author.id' => ['value' => $author->getId()]]),
            new Term(term: ['published' => ['value' => true]]),
        ];

        if ($viewer !== $author && !$viewer->isSuperAdmin()) {
            $superAdminSubConditions = $this->getFiltersForProjectViewerCanSee(
                projectPath: 'proposal.project',
                viewer: $viewer
            );
            $subBoolQuery = new BoolQuery();
            $superAdminBoolQuery = new BoolQuery();
            foreach ($superAdminSubConditions as $superAdminSubCondition) {
                $superAdminBoolQuery->addShould(args: $superAdminSubCondition);
            }
            $subBoolQuery->addMust(args: $superAdminBoolQuery)->addMust(args: $superAdminBoolQuery);
            if (!$viewer->isAdmin()) {
                $subBoolQuery->addMust(args: new Term(term: ['proposal.visible' => ['value' => true]]));
            }
            $conditions[] = (new BoolQuery())
                ->addShould(args: (new BoolQuery())->addMustNot(args: new Exists(field: 'proposal')))
                ->addShould(args: $subBoolQuery)
            ;
        }

        foreach ($conditions as $condition) {
            $boolQuery->addFilter(filter: $condition);
        }
        $boolQuery->addMustNot(args: new Exists(field: 'trashedStatus'));
        $query = new Query(query: $boolQuery);
        $query->addSort(sort: ['createdAt' => ['order' => 'DESC'], 'id' => new \stdClass()]);

        return $query;
    }
}
