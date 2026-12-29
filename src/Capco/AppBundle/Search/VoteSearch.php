<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousVote;
use Capco\AppBundle\Entity\Interfaces\DebateArgumentInterface;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\AbstractVoteRepository;
use Capco\AppBundle\Repository\Debate\DebateAnonymousVoteRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\UserBundle\Entity\User;
use Elastica\Aggregation\Terms;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Exists;
use Elastica\Query\Term;
use Elastica\Query\Terms as QueryTerms;
use Elastica\Result;
use Elastica\ResultSet;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class VoteSearch extends Search
{
    public function __construct(
        Index $index,
        private readonly AbstractVoteRepository $abstractVoteRepository,
        private readonly DebateAnonymousVoteRepository $debateAnonymousVoteRepository,
        private readonly ProjectRepository $projectRepository,
        private readonly AbstractStepRepository $abstractStepRepository
    ) {
        parent::__construct(index: $index);
        $this->type = 'vote';
        $this->index = $index;
    }

    public function getVotesByAuthorViewerCanSee(
        User $author,
        User $viewer,
        ?string $contribuableId,
        int $limit = 100,
        ?string $cursor = null,
        bool $onlyAccounted = false
    ): ElasticsearchPaginatedResult {
        $query = $this->createVotesByAuthorViewerCanSeeQuery(
            author: $author,
            viewer: $viewer,
            contribuableId: $contribuableId,
            onlyAccounted: $onlyAccounted
        );
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    public function getVotesByUser(
        User $user,
        int $limit = 100,
        ?string $cursor = null,
        bool $onlyAccounted = false
    ): ElasticsearchPaginatedResult {
        $query = $this->createVotesByUserQuery(user: $user, onlyAccounted: $onlyAccounted);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    public function getPublicVotesByAuthor(
        User $author,
        int $limit = 100,
        ?string $cursor = null,
        bool $onlyAccounted = false
    ): ElasticsearchPaginatedResult {
        $query = $this->createPublicVotesByAuthorQuery(author: $author, onlyAccounted: $onlyAccounted);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return $this->getData(cursors: $cursors, response: $response);
    }

    public function getVotesCountsByOpinion(string $opinionId): ResultSet
    {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Term(term: ['opinion.id' => $opinionId]))
            ->addFilter(filter: new Term(term: ['opinion.published' => true]))
        ;

        $query = new Query(query: $boolQuery);
        $query->setSize(size: 0);
        $agg = new Terms(name: 'votesCounts');
        $agg->setField(field: 'value')->setSize(size: Search::BIG_INT_VALUE);
        $query->addAggregation(agg: $agg);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);

        return $this->index->search(query: $query);
    }

    public function getVotesCountsByVersion(string $versionId): ResultSet
    {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Term(term: ['opinionVersion.id' => $versionId]))
            ->addFilter(filter: new Term(term: ['opinionVersion.published' => true]))
        ;

        $query = new Query(query: $boolQuery);
        $query->setSize(size: 0);
        $agg = new Terms(name: 'votesCounts');
        $agg->setField(field: 'value')->setSize(size: Search::BIG_INT_VALUE);
        $query->addAggregation(agg: $agg);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);

        return $this->index->search(query: $query);
    }

    public function getSortField(string $field): string
    {
        return match ($field) {
            'CREATED_AT' => 'createdAt',
            default => 'publishedAt',
        };
    }

    public function searchProposalVotes(array $keys): array
    {
        $resultSets = $this->proposalVotesQuery(keys: $keys);
        $results = [];
        $points = [];
        foreach ($resultSets as $resultKey => $resultSet) {
            $points[$resultKey] ??= 0;

            if (!empty($resultSet->getResults())) {
                $transform = static function (Result $result) use ($keys) {
                    if (
                        isset(
                            $result->getHit()['_source']['proposal'],
                            $result->getHit()['_source']['proposal']['countByStep']
                        )
                    ) {
                        foreach (
                            $result->getHit()['_source']['proposal']['countByStep'] as $pointedSteps
                        ) {
                            if (
                                isset($pointedSteps['step'], $keys[0]['step'])
                                && $pointedSteps['step']['id'] === $keys[0]['step']->getId()
                            ) {
                                return $pointedSteps['numericPoints'];
                            }
                            if (
                                isset($pointedSteps['step'], $keys[1]['step'])
                                && $pointedSteps['step']['id'] === $keys[1]['step']->getId()
                            ) {
                                return $pointedSteps['numericPoints'];
                            }

                            continue;
                        }
                    }

                    return 0;
                };

                $map = [];

                foreach ($resultSet->getResults() as $key => $result) {
                    $map[$key] = $transform(result: $result);
                }
                $points[$resultKey] += $map[0];
            }

            $connection = new ElasticsearchPaginatedResult(
                entities: $this->getHydratedResultsFromResultSet(repository: $this->abstractVoteRepository, resultSet: $resultSet),
                cursors: $this->getCursors(resultSet: $resultSet),
                totalCount: $resultSet->getTotalHits()
            );
            $connection->totalPointsCount = $points[$resultKey];
            $results[] = $connection;
        }

        return $results;
    }

    public function searchArgumentVotes(
        Argument $argument,
        int $limit,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        return $this->searchEntityVotes(
            entityId: $argument->getId(),
            entityIdTerm: 'argument.id',
            limit: $limit,
            filters: [],
            sort: null,
            cursor: $cursor
        );
    }

    public function searchDebateArgumentVotes(
        DebateArgumentInterface $debateArgument,
        int $limit,
        ?array $orderBy = null,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        return $this->searchEntityVotes(
            entityId: $debateArgument->getId(),
            entityIdTerm: 'debateArgument.id',
            limit: $limit,
            filters: [],
            sort: $orderBy,
            cursor: $cursor
        );
    }

    public function searchDebateVote(
        Debate $debate,
        array $filters,
        int $limit,
        ?array $orderBy = null,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $terms = ['objectType' => ['debateAnonymousVote', 'vote']];

        return $this->searchEntityVotes(
            entityId: $debate->getId(),
            entityIdTerm: 'debate.id',
            limit: $limit,
            filters: $filters,
            sort: $orderBy,
            cursor: $cursor,
            terms: $terms
        );
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countStepVotes(
        AbstractStep $step,
        array $filters,
        int $limit,
        ?array $orderBy = null,
        ?string $cursor = null
    ): int {
        $terms = ['objectType' => ['vote', 'debateAnonymousVote']];
        if (isset($filters['anonymous']) && null !== $filters['anonymous']) {
            $terms['objectType'] = $filters['anonymous'] ? ['debateAnonymousVote'] : ['vote'];
        }
        unset($filters['anonymous']);

        return $this->searchEntityVotes(
            entityId: $step->getId(),
            entityIdTerm: 'step.id',
            limit: $limit,
            filters: $filters,
            sort: $orderBy,
            cursor: $cursor,
            terms: $terms
        )->getTotalCount();
    }

    public function searchCommentVotes(
        Comment $comment,
        int $limit,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        return $this->searchEntityVotes(entityId: $comment->getId(), entityIdTerm: 'comment.id', limit: $limit, filters: [], sort: null, cursor: $cursor);
    }

    public function searchSourceVotes(
        Source $source,
        int $limit,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        return $this->searchEntityVotes(entityId: $source->getId(), entityIdTerm: 'source.id', limit: $limit, filters: [], sort: null, cursor: $cursor);
    }

    public function searchConsultationVotes(
        Consultation $consultation,
        int $limit,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = (new BoolQuery())->addFilter(
            filter: new Term(term: ['consultation.id' => $consultation->getId()])
        );

        return $this->createConsultationVotesQuery(boolQuery: $boolQuery, limit: $limit, cursor: $cursor);
    }

    public function searchConsultationStepVotes(
        ConsultationStep $consultationStep,
        int $limit,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = (new BoolQuery())->addFilter(
            filter: new Term(term: ['step.id' => $consultationStep->getId()])
        );

        return $this->createConsultationVotesQuery(boolQuery: $boolQuery, limit: $limit, cursor: $cursor);
    }

    private function createConsultationVotesQuery(
        BoolQuery $boolQuery,
        int $limit,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery->addFilter(filter: new Term(term: ['published' => true]))->addFilter(
            filter: (new BoolQuery())
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'opinion.id')))
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'opinionVersion.id')))
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'argument.id')))
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'source.id')))
        );

        $query = new Query(query: $boolQuery);
        $query->setSize(size: $limit);
        $this->applyCursor(query: $query, cursor: $cursor);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        if (0 === $limit && null === $cursor) {
            return new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: $response->getTotalHits());
        }

        return $this->getData(cursors: $cursors, response: $response);
    }

    private function searchEntityVotes(
        string $entityId,
        string $entityIdTerm,
        int $limit,
        array $filters = [],
        ?array $sort = null,
        ?string $cursor = null,
        ?array $terms = []
    ): ElasticsearchPaginatedResult {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(filter: new Term(term: [$entityIdTerm => $entityId]));
        $boolQuery->addFilter(
            filter: (new BoolQuery())
                ->addShould(
                    args: (new BoolQuery())
                        ->addFilter(filter: new Exists(field: 'isAccounted'))
                        ->addFilter(filter: new Term(term: ['isAccounted' => true]))
                )
                ->addShould(args: (new BoolQuery())->addMustNot(args: new Exists(field: 'isAccounted')))
        );

        if (!empty($terms)) {
            foreach ($terms as $key => $value) {
                if (null !== $key && null !== $value) {
                    $boolQuery->addFilter(filter: new QueryTerms(field: $key, terms: $value));
                }
            }
        }

        if (!empty($filters)) {
            foreach ($filters as $key => $value) {
                if (null !== $key && null !== $value) {
                    $boolQuery->addFilter(filter: new Term(term: [$key => $value]));
                }
            }
        } else {
            $boolQuery->addFilter(filter: new Term(term: ['published' => true]));
        }

        $query = new Query(query: $boolQuery);
        if ($sort) {
            $this->setSortWithId(query: $query, sortArgs: [
                $this->getSortField(field: $sort['field']) => ['order' => $sort['direction']],
            ]);
        }

        $query->setTrackTotalHits(trackTotalHits: true);
        $this->applyCursor(query: $query, cursor: $cursor);
        if (!isset($terms['objectType'])) {
            $this->addObjectTypeFilter(query: $query, type: $this->type);
        }
        $query->setSource(params: ['id', 'objectType', 'geoip']);
        $query->setSize(size: $limit);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        if (0 === $limit && null === $cursor) {
            return new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: $response->getTotalHits());
        }

        return $this->getData(cursors: $cursors, response: $response);
    }

    /**
     * @return array<ResultSet>
     */
    private function proposalVotesQuery(array $keys): array
    {
        $client = $this->index->getClient();
        $globalQuery = new \Elastica\Multi\Search(client: $client);

        foreach ($keys as $key) {
            $boolQuery = new BoolQuery();
            $boolQuery->addFilter(filter: new Term(term: ['proposal.id' => $key['proposal']->getId()]));
            $step = $key['step'] ?? null;
            if ($step) {
                $boolQuery->addFilter(filter: new Term(term: ['step.id' => $step->getId()]));
            } elseif (isset($key['visibleStepIds'])) {
                $boolQuery->addFilter(filter: new QueryTerms(field: 'step.id', terms: $key['visibleStepIds']));
            }

            if (!$key['includeUnpublished']) {
                $boolQuery->addFilter(filter: new Term(term: ['published' => true]));
            }

            if (!$key['includeNotAccounted']) {
                $boolQuery->addFilter(filter: new Term(term: ['isAccounted' => true]));
            }
            [$cursor, $field, $direction, $limit] = [
                $key['args']->offsetGet('after'),
                $key['args']->offsetGet('orderBy')['field'],
                $key['args']->offsetGet('orderBy')['direction'],
                $key['args']->offsetGet('first'),
            ];

            $query = new Query(query: $boolQuery);
            $this->setSortWithId(query: $query, sortArgs: [
                $this->getSortField(field: $field) => ['order' => $direction],
            ]);
            if ($limit) {
                $query->setSize(size: $limit + 1);
            }
            $this->applyCursor(query: $query, cursor: $cursor);

            $searchQuery = $this->index->createSearch(query: $query);
            $this->addObjectTypeFilter(query: $query, type: $this->type);
            $query->setTrackTotalHits(trackTotalHits: true);
            //            dd(json_encode($query->toArray()));
            $searchQuery->setQuery(query: $query);
            $globalQuery->addSearch(search: $searchQuery);
        }

        $responses = $globalQuery->search();

        return $responses->getResultSets();
    }

    private function getData(array $cursors, ResultSet $response): ElasticsearchPaginatedResult
    {
        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromRepositories(
                repositories: [
                    AbstractVote::getElasticsearchTypeName() => $this->abstractVoteRepository,
                    DebateAnonymousVote::getElasticsearchTypeName() => $this->debateAnonymousVoteRepository,
                ],
                set: $response
            ),
            cursors: $cursors,
            totalCount: $response->getTotalHits()
        );
    }

    private function createVotesByAuthorViewerCanSeeQuery(
        User $author,
        User $viewer,
        ?string $contribuableId,
        bool $onlyAccounted = false
    ): Query {
        $boolQuery = new BoolQuery();

        $canOrganizationView = false;

        if ($contribuableId) {
            $globalId = GlobalId::fromGlobalId(globalId: $contribuableId);
            [$type, $id] = [$globalId['type'], $globalId['id']];
            if ($type === ucfirst(string: Project::getElasticsearchTypeName())) {
                $project = $this->projectRepository->find(id: $id);
                $projectOwner = $project->getOwner();
                if ($projectOwner instanceof Organization && $viewer->getOrganization() === $projectOwner) {
                    $canOrganizationView = true;
                }

                $boolQuery
                    ->addFilter(
                        filter: new Term(term: [
                            'project.id' => ['value' => $id],
                        ])
                    )
                    ->addFilter(filter: new Exists(field: 'project'))
                ;
            } elseif (strpos(haystack: (string) $type, needle: 'Step')) {
                $step = $this->abstractStepRepository->find(id: $id);
                $project = $step->getProject();
                $projectOwner = $project->getOwner();
                if ($projectOwner instanceof Organization && $viewer->getOrganization() === $projectOwner) {
                    $canOrganizationView = true;
                }
                $boolQuery
                    ->addFilter(
                        filter: new Term(term: [
                            'step.id' => ['value' => $id],
                        ])
                    )
                    ->addFilter(filter: new Exists(field: 'step'))
                ;
            } else {
                throw new UserError(message: 'The contribuableId "' . $contribuableId . '" does not match any Project or Step.');
            }
        }

        $conditions = [
            new Term(term: ['user.id' => ['value' => $author->getId()]]),
            new Term(term: ['published' => ['value' => true]]),
        ];

        if ($onlyAccounted) {
            $boolQuery->addFilter(filter: new Term(term: ['isAccounted' => ['value' => true]]));
        }

        $projectViewerCanSeeShouldQuery = new BoolQuery();
        foreach ($this->getFiltersForProjectViewerCanSee(projectPath: 'project', viewer: $viewer) as $filter) {
            $projectViewerCanSeeShouldQuery->addShould(args: $filter);
        }

        $hidePrivate = $viewer !== $author && (!$viewer->isAdmin() && !$canOrganizationView);

        if ($hidePrivate) {
            $conditions[] = new Term(term: ['private' => ['value' => false]]);
            $firstShouldQuery = (new BoolQuery())
                ->addMustNot(args: new Exists(field: 'proposal'))
                ->addMustNot(args: new Exists(field: 'comment'))
                ->addFilter(filter: new Exists(field: 'project'))
                ->addFilter(filter: $projectViewerCanSeeShouldQuery)
            ;

            $secondShouldQuery = (new BoolQuery())
                ->addMustNot(args: new Exists(field: 'comment'))
                ->addMust(args: new Exists(field: 'proposal'))
                ->addMust(args: $projectViewerCanSeeShouldQuery)
            ;

            $thirdShouldQuerySubMustQuery = (new BoolQuery())->addMust(
                args: $projectViewerCanSeeShouldQuery
            );

            if (!$viewer->isAdmin()) {
                $secondShouldQuery->addMust(args: new Term(term: ['proposal.visible' => ['value' => true]]));
                $thirdShouldQuerySubMustQuery->addMust(
                    args: new Term(term: ['proposal.visible' => ['value' => true]])
                );
            }

            $thirdShouldQuery = (new BoolQuery())
                ->addFilter(
                    filter: (new BoolQuery())
                        ->addShould(args: (new BoolQuery())->addMustNot(args: new Exists(field: 'proposal')))
                        ->addShould(args: $thirdShouldQuerySubMustQuery)
                )
                ->addFilter(filter: new Exists(field: 'comment'))
                ->addMustNot(args: new Exists(field: 'comment.trashedStatus'))
            ;

            $conditions[] = (new BoolQuery())
                ->addShould(args: $firstShouldQuery)
                ->addShould(args: $secondShouldQuery)
                ->addShould(args: $thirdShouldQuery)
            ;
        }

        foreach ($conditions as $condition) {
            $boolQuery->addFilter(filter: $condition);
        }
        $query = new Query(query: $boolQuery);
        $query->addSort(sort: ['createdAt' => ['order' => 'DESC'], 'id' => new \stdClass()]);

        return $query;
    }

    private function createPublicVotesByAuthorQuery(
        User $author,
        bool $onlyAccounted = false
    ): Query {
        $boolQuery = new BoolQuery();

        $boolQuery
            ->addFilter(
                filter: (new BoolQuery())
                    ->addShould(
                        args: (new BoolQuery())
                            ->addMustNot(args: new Exists(field: 'comment'))
                            ->addMustNot(args: new Exists(field: 'proposal'))
                            ->addFilter(filter: new Exists(field: 'project'))
                            ->addFilter(
                                filter: new Term(term: [
                                    'project.visibility' => [
                                        'value' => ProjectVisibilityMode::VISIBILITY_PUBLIC,
                                    ],
                                ])
                            )
                    )
                    ->addShould(
                        args: (new BoolQuery())
                            ->addMustNot(args: new Exists(field: 'comment'))
                            ->addFilter(filter: new Exists(field: 'proposal'))
                            ->addFilter(filter: new Term(term: ['proposal.visible' => ['value' => true]]))
                            ->addFilter(
                                filter: new Term(term: [
                                    'project.visibility' => [
                                        'value' => ProjectVisibilityMode::VISIBILITY_PUBLIC,
                                    ],
                                ])
                            )
                    )
                    ->addShould(
                        args: (new BoolQuery())
                            ->addFilter(filter: new Exists(field: 'comment'))
                            ->addFilter(
                                filter: (new BoolQuery())
                                    ->addShould(
                                        args: (new BoolQuery())
                                            ->addFilter(
                                                filter: new Term(term: ['proposal.visible' => ['value' => true]])
                                            )
                                            ->addFilter(
                                                filter: (new BoolQuery())->addFilter(
                                                    filter: new Term(term: [
                                                        'project.visibility' => [
                                                            'value' => ProjectVisibilityMode::VISIBILITY_PUBLIC,
                                                        ],
                                                    ])
                                                )
                                            )
                                    )
                                    ->addShould(
                                        args: (new BoolQuery())->addMustNot(args: new Exists(field: 'proposal'))
                                    )
                            )
                            ->addMustNot(args: new Exists(field: 'comment.trashedStatus'))
                    )
            )
            ->addFilter(filter: new Term(term: ['published' => ['value' => true]]))
            ->addFilter(filter: new Term(term: ['user.id' => ['value' => $author->getId()]]))
            ->addFilter(filter: new Term(term: ['private' => ['value' => false]]))
        ;

        if ($onlyAccounted) {
            $boolQuery->addFilter(filter: new Term(term: ['isAccounted' => ['value' => true]]));
        }
        $query = new Query(query: $boolQuery);
        $query->addSort(sort: ['createdAt' => ['order' => 'DESC'], 'id' => new \stdClass()]);

        return $query;
    }

    private function createVotesByUserQuery(User $user, bool $onlyAccounted = false): Query
    {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Term(term: ['user.id' => ['value' => $user->getId()]]))
            ->addFilter(filter: new Term(term: ['published' => ['value' => true]]))
        ;
        if ($onlyAccounted) {
            $boolQuery->addFilter(filter: new Term(term: ['isAccounted' => ['value' => true]]));
        }
        $query = new Query(query: $boolQuery);
        $query->addSort(sort: ['createdAt' => ['order' => 'DESC'], 'id' => new \stdClass()]);

        return $query;
    }
}
