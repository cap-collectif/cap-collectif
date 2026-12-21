<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\ProposalOrderField;
use Capco\AppBundle\Enum\ProposalsState;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\Enum\ProposalTrashedStatus;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Entity\User;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\GeoBoundingBox;
use Elastica\Query\Term;
use Elastica\ResultSet;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Uid\Uuid;

class ProposalSearch extends Search
{
    // The int value represent the applied boost in the search queries.
    final public const SEARCH_FIELDS = [
        'proposalTitle' => 9,
        'proposalTitle.std' => 9,
        'author.username.std' => 4,
        'author.username' => 4,
        'reference' => 1,
        'reference.std' => 1,
        'proposalBody' => 8,
        'proposalBody.std' => 8,
        'teaser' => 7,
        'teaser.std' => 7,
        'district.name' => 5,
        'district.name.std' => 5,
        'address.std' => 6,
        'address' => 6,
    ];

    final public const NESTED_SEARCH_FIELDS = [
        'responses.textValue.std' => 3,
        'responses.textValue' => 3,
        'responses.objectValue.labels' => 2,
        'responses.objectValue.other' => 2,
    ];

    public function __construct(
        Index $index,
        private readonly ProposalRepository $proposalRepo,
        private readonly TokenStorageInterface $tokenStorage
    ) {
        parent::__construct(index: $index);
        $this->type = 'proposal';
    }

    /**
     * @param array<string, mixed> $providedFilters
     */
    public function searchProposalsByProject(
        Project $project,
        string $order,
        array $providedFilters,
        int $limit,
        ?string $cursor
    ): ElasticsearchPaginatedResult {
        $boolQuery = new BoolQuery();
        if ($providedFilters['term']) {
            $this->searchTermsInMultipleNestedFields(boolQuery: $boolQuery, terms: [$providedFilters['term']]);
        }
        $boolQuery->addFilter(filter: new Term(term: ['project.id' => ['value' => $project->getId()]]));
        $this->excludeMissingRequirementsProposals(boolQuery: $boolQuery);
        $this->restrictPendingModeration(query: $boolQuery);

        $this->applyInaplicableFilters(boolQuery: $boolQuery, filters: $providedFilters);
        $stateTerms = [];

        $filters = $this->getFilters(providedFilters: $providedFilters);
        $this->excludePendingModeration(boolQuery: $boolQuery, filters: $filters);

        foreach ($filters as $key => $value) {
            $term = new Term(term: [$key => ['value' => $value]]);
            if (
                isset($providedFilters['state'])
                && ProposalsState::ALL === $providedFilters['state']
                && \in_array(needle: $key, haystack: ['draft', 'published', 'trashed'], strict: true)
            ) {
                $stateTerms[] = $term;
            } else {
                $boolQuery->addFilter(filter: $term);
            }
        }

        if (\count(value: $stateTerms) > 0) {
            $stateTerms[] = $this->getPendingModerationQuery();
            $subBoolQuery = new BoolQuery();
            foreach ($stateTerms as $stateTerm) {
                $subBoolQuery->addShould(args: $stateTerm);
            }
            $boolQuery->addFilter(filter: $subBoolQuery);
        }

        $query = new Query(query: $boolQuery);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id'])->setSize(size: $limit);

        $stepid = $providedFilters['step'];
        if ($providedFilters['step']) {
            $stepid = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $providedFilters['step']);
            if ($stepid && isset($stepid['id'])) {
                $stepid = $stepid['id'];
            }
        }
        $query->setSort(sortArgs: [['_score' => 'DESC'], ['id' => new \stdClass()]]);

        if ($order) {
            $query->setSort(sortArgs: [
                !$providedFilters['term']
                    ? $this->getProposalSort(order: $order, stepId: $stepid)
                    : ['_score' => ['order' => 'desc']],
                ['id' => new \stdClass()],
            ]);
        }

        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $ids = [];
        $cursors = [];
        foreach ($resultSet as $result) {
            $ids[] = $result->getData()['id'];
            $cursors[] = $result->getParam(name: 'sort');
        }
        $proposals = $this->getHydratedResults(repository: $this->proposalRepo, ids: $ids);

        return new ElasticsearchPaginatedResult(entities: $proposals, cursors: $cursors, totalCount: $resultSet->getTotalHits());
    }

    // This method is called in ProposalFormProposalsDataLoader and is based only on the first collectstep of the project.
    /**
     * @param array<string, mixed> $providedFilters
     */
    public function searchProposals(
        int $limit,
        array $providedFilters,
        int $seed,
        ?string $cursor,
        ?string $term = null,
        ?array $orders = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = new BoolQuery();
        $this->excludeMissingRequirementsProposals(boolQuery: $boolQuery);
        $this->restrictPendingModeration(query: $boolQuery);

        $reference = $providedFilters['reference'] ?? null;
        if ($term && $reference) {
            $this->searchTermsInMultipleNestedFields(
                boolQuery: $boolQuery,
                terms: [$term, $reference],
                searchFields: [
                    'proposalTitle' => 9,
                    'proposalTitle.std' => 9,
                    'reference' => 8,
                    'reference.std' => 8,
                ],
            );
        } elseif ($reference) {
            $this->searchTermsInMultipleNestedFields(
                boolQuery: $boolQuery,
                terms: [$reference],
                searchFields: [
                    'reference' => 9,
                    'reference.std' => 9,
                ]
            );
        } elseif ($term) {
            $this->searchTermsInMultipleNestedFields(boolQuery: $boolQuery, terms: [$term]);
        }
        $this->applyInaplicableFilters(boolQuery: $boolQuery, filters: $providedFilters);
        $stateTerms = [];
        $filters = $this->getFilters(providedFilters: $providedFilters);
        $this->excludePendingModeration(boolQuery: $boolQuery, filters: $filters);
        foreach ($filters as $key => $value) {
            if ('proposalAnalysts.analyst.id' === $key) {
                $this->addAnalystFilters(boolQuery: $boolQuery, analysts: $value);

                continue;
            }

            $term = new Term(term: [$key => ['value' => $value]]);

            if (
                \in_array(needle: $key, haystack: ['draft', 'published', 'trashed'], strict: true)
                && (isset($providedFilters['state'])
                    && ProposalsState::ALL === $providedFilters['state'])
            ) {
                $stateTerms[] = $term;
            } else {
                $boolQuery->addFilter(filter: $term);
            }
        }
        if (
            isset($providedFilters['restrictedViewerId'])
            && $providedFilters['restrictedViewerId']
        ) {
            $terms = [
                new Term(term: [
                    'proposalAnalysts.analyst.id' => [
                        'value' => $providedFilters['restrictedViewerId'],
                    ],
                ]),
                new Term(term: ['author.id' => ['value' => $providedFilters['restrictedViewerId']]]),
                new Term(term: ['supervisor.id' => ['value' => $providedFilters['restrictedViewerId']]]),
                new Term(term: [
                    'decisionMaker.id' => ['value' => $providedFilters['restrictedViewerId']],
                ]),
            ];

            $subBoolQuery = new BoolQuery();
            foreach ($terms as $term) {
                $subBoolQuery->addShould(args: $term);
            }
            $boolQuery->addMust(args: $subBoolQuery);
        }
        if (\count(value: $stateTerms) > 0) {
            $stateTerms[] = $this->getPendingModerationQuery();
            $subBoolQuery = new BoolQuery();
            foreach ($stateTerms as $stateTerm) {
                $subBoolQuery->addShould(args: $stateTerm);
            }
            $boolQuery->addFilter(filter: $subBoolQuery);
        }

        $geoBoundingBox = $providedFilters['geoBoundingBox'] ?? null;
        if ($geoBoundingBox) {
            $boundingBox = $this->getGeoBoundingBoxFilter(geoBoundingBox: $geoBoundingBox);
            $boolQuery->addFilter(filter: $boundingBox);
        }

        $sortParams = [];
        if (1 === \count(value: $orders) && 'random' === $orders[0]) {
            $query = $this->getRandomSortedQuery(query: $boolQuery, seed: $seed);
            $sortParams[] = ['_score' => new \stdClass()];
            $sortParams[] = ['id' => new \stdClass()];
            $query->setSort(sortArgs: $sortParams);
        } else {
            $query = new Query(query: $boolQuery);
            $stepid = $providedFilters['collectStep'] ?? $providedFilters['selectionStep'];
            if ($stepid) {
                $stepid = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $stepid);
                if ($stepid && isset($stepid['id'])) {
                    $stepid = $stepid['id'];
                }
            }

            if (\count(value: $orders) > 0) {
                foreach ($orders as $order) {
                    $sortParams[] = $this->getProposalSort(order: $order, stepId: $stepid);
                }
                $sortParams[] = ['id' => new \stdClass()];
                $query->setSort(sortArgs: $sortParams);
            }
        }

        $excludeViewerVotesFilter = $providedFilters['excludeViewerVotes'] ?? null;
        if ($excludeViewerVotesFilter) {
            $this->applyExcludeViewerVotesFilter(boolQuery: $boolQuery);
        }

        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id'])->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits();
        $resultSet = $this->index->search(query: $query);

        $ids = [];
        $cursors = [];
        foreach ($resultSet as $result) {
            $ids[] = $result->getData()['id'];
            $cursors[] = $result->getParam(name: 'sort');
        }
        $proposals = $this->getHydratedResults(repository: $this->proposalRepo, ids: $ids);

        return new ElasticsearchPaginatedResult(entities: $proposals, cursors: $cursors, totalCount: $resultSet->getTotalHits());
    }

    public static function findOrderFromFieldAndDirection(string $field, string $direction): string
    {
        $orderASC = OrderDirection::ASC === $direction;

        switch ($field) {
            case ProposalOrderField::VOTES:
                $orderASC ? $order = 'least-votes' : $order = 'votes';

                break;

            case ProposalOrderField::POINTS:
                $orderASC ? $order = 'least-points' : $order = 'points';

                break;

            case ProposalOrderField::REVISION_AT:
                $orderASC ? $order = 'old-revisions' : $order = 'last-revisions';

                break;

            case ProposalOrderField::PUBLISHED_AT:
                $orderASC ? $order = 'old-published' : $order = 'last-published';

                break;

            case ProposalOrderField::CREATED_AT:
                $orderASC ? $order = 'old' : $order = 'last';

                break;

            case ProposalOrderField::COMMENTS:
                $order = 'comments';

                break;

            case ProposalOrderField::COST:
                $orderASC ? $order = 'cheap' : $order = 'expensive';

                break;

            case ProposalOrderField::CATEGORY:
                $orderASC ? $order = 'category-asc' : $order = 'category-desc';

                break;

            case ProposalOrderField::DISTRICT:
                $orderASC ? $order = 'district-asc' : $order = 'district-desc';

                break;

            case ProposalOrderField::NUMBER_OF_MESSAGES_RECEIVED:
                $orderASC ? $order = 'least-messages-received' : $order = 'most-messages-received';

                break;

            default:
                $order = 'random';

                break;
        }

        return $order;
    }

    /**
     * @param array<string, mixed> $providedFilters
     */
    public function searchProposalAssignedToViewer(
        string $projectId,
        string $viewerId,
        array $providedFilters,
        string $order,
        ?string $state = null,
        int $limit = 20,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = new BoolQuery();
        if (isset($providedFilters['term'])) {
            $this->searchTermsInMultipleFields(
                query: $boolQuery,
                fields: self::SEARCH_FIELDS,
                terms: $providedFilters['term'],
                type: 'phrase_prefix'
            );
        }
        if (!empty($providedFilters)) {
            $this->applyInaplicableFilters(boolQuery: $boolQuery, filters: $providedFilters);
            $filters = $this->getFilters(providedFilters: $providedFilters);
            foreach ($filters as $key => $value) {
                if ('proposalAnalysts.analyst.id' === $key) {
                    $this->addAnalystFilters(boolQuery: $boolQuery, analysts: $value);

                    continue;
                }

                $boolQuery->addFilter(filter: new Term(term: [$key => ['value' => $value]]));
            }
        }

        $boolQuery->addFilter(filter: new Term(term: ['project.id' => ['value' => $projectId]]));

        $shouldQuery = new BoolQuery();
        if (ProposalStatementState::TODO === $state) {
            $this->addAssignedViewerProposalsTodo(boolQuery: $shouldQuery, viewerId: $viewerId);
        } elseif (ProposalStatementState::DONE === $state) {
            $this->addAssignedViewerProposalsDone(boolQuery: $shouldQuery, viewerId: $viewerId);
        } else {
            $shouldQuery
                ->addShould(args: new Term(term: ['proposalAnalysts.analyst.id' => ['value' => $viewerId]]))
                ->addShould(args: new Term(term: ['supervisor.id' => ['value' => $viewerId]]))
                ->addShould(args: new Term(term: ['decisionMaker.id' => ['value' => $viewerId]]))
            ;
        }

        $boolQuery->addFilter(filter: $shouldQuery);
        $query = new Query(query: $boolQuery);

        if ($order) {
            $query->setSort(sortArgs: [$this->getProposalSort(order: $order, stepId: null), ['id' => new \stdClass()]]);
        }

        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id'])->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return $this->getData(cursors: $cursors, response: $resultSet);
    }

    /**
     * @param string[] $analysts
     */
    private function addAnalystFilters(BoolQuery $boolQuery, array $analysts): void
    {
        foreach ($analysts as $analyst) {
            if (!Uuid::isValid(uuid: $analyst)) {
                $analyst = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $analyst, returnId: true);
            }

            $boolQuery->addFilter(filter: new Term(term: ['proposalAnalysts.analyst.id' => ['value' => $analyst]]));
        }
    }

    private function addAssignedViewerProposalsTodo(BoolQuery $boolQuery, string $viewerId): void
    {
        $boolQuery
            ->addShould(
                args: (new BoolQuery())
                    ->addShould(
                        args: (new BoolQuery())
                            ->addMustNot(
                                args: (new Query\Nested())->setPath(path: 'analyses')->setQuery(
                                    query: (new BoolQuery())->addFilter(
                                        filter: new Term(term: [
                                            'analyses.updatedBy.id' => ['value' => $viewerId],
                                        ])
                                    )
                                )
                            )
                            ->addFilter(
                                filter: new Term(term: ['proposalAnalysts.analyst.id' => ['value' => $viewerId]])
                            )
                    )
                    ->addShould(
                        args: (new Query\Nested())->setPath(path: 'analyses')->setQuery(
                            query: (new BoolQuery())
                                ->addFilter(
                                    filter: new Term(term: ['analyses.updatedBy.id' => ['value' => $viewerId]])
                                )
                                ->addFilter(
                                    filter: new Term(term: [
                                        'analyses.state' => [
                                            'value' => ProposalStatementState::IN_PROGRESS,
                                        ],
                                    ])
                                )
                        )
                    )
            )
            ->addShould(
                args: (new BoolQuery())
                    ->addFilter(filter: new Term(term: ['supervisor.id' => ['value' => $viewerId]]))
                    ->addFilter(
                        filter: (new BoolQuery())
                            ->addShould(
                                args: (new BoolQuery())
                                    ->addFilter(
                                        filter: new Term(term: [
                                            'assessment.updatedBy.id' => ['value' => $viewerId],
                                        ])
                                    )
                                    ->addFilter(
                                        filter: new Term(term: [
                                            'assessment.state' => [
                                                'value' => ProposalStatementState::IN_PROGRESS,
                                            ],
                                        ])
                                    )
                            )
                            ->addShould(
                                args: (new BoolQuery())->addMustNot(args: new Query\Exists(field: 'assessment'))
                            )
                    )
            )
            ->addShould(
                args: (new BoolQuery())
                    ->addFilter(filter: new Term(term: ['decisionMaker.id' => ['value' => $viewerId]]))
                    ->addFilter(
                        filter: (new BoolQuery())
                            ->addShould(
                                args: (new BoolQuery())
                                    ->addFilter(
                                        filter: new Term(term: [
                                            'decision.updatedBy.id' => ['value' => $viewerId],
                                        ])
                                    )
                                    ->addFilter(
                                        filter: new Term(term: [
                                            'decision.state' => [
                                                'value' => ProposalStatementState::IN_PROGRESS,
                                            ],
                                        ])
                                    )
                            )
                            ->addShould(args: (new BoolQuery())->addMustNot(args: new Query\Exists(field: 'decision')))
                    )
            )
        ;
    }

    private function addAssignedViewerProposalsDone(BoolQuery $boolQuery, string $viewerId): void
    {
        $boolQuery
            ->addShould(
                args: (new Query\Nested())->setPath(path: 'analyses')->setQuery(
                    query: (new BoolQuery())
                        ->addFilter(filter: new Term(term: ['analyses.updatedBy.id' => ['value' => $viewerId]]))
                        ->addMustNot(
                            args: new Term(term: [
                                'analyses.state' => [
                                    'value' => ProposalStatementState::IN_PROGRESS,
                                ],
                            ])
                        )
                )
            )
            ->addShould(
                args: (new BoolQuery())
                    ->addFilter(filter: new Term(term: ['supervisor.id' => ['value' => $viewerId]]))
                    ->addFilter(filter: new Query\Exists(field: 'assessment'))
                    ->addFilter(
                        filter: (new BoolQuery())->addMustNot(
                            args: new Term(term: [
                                'assessment.state' => [
                                    'value' => ProposalStatementState::IN_PROGRESS,
                                ],
                            ])
                        )
                    )
            )

            ->addShould(
                args: (new BoolQuery())
                    ->addFilter(filter: new Term(term: ['decisionMaker.id' => ['value' => $viewerId]]))
                    ->addFilter(filter: new Query\Exists(field: 'decision'))
                    ->addFilter(
                        filter: new Term(term: ['decision.state' => ['value' => ProposalStatementState::DONE]])
                    )
            )
        ;
    }

    private function getData(array $cursors, ResultSet $response): ElasticsearchPaginatedResult
    {
        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->proposalRepo, resultSet: $response),
            cursors: $cursors,
            totalCount: $response->getTotalHits()
        );
    }

    /**
     * @return array<string, array{order: string, missing?: string}|array{order: string, nested_path: string, nested_filter?: array{term: non-empty-array<string, null|string>}}|array{order: string, unmapped_type?: string}>
     */
    private function getProposalSort(string $order, ?string $stepId): array
    {
        switch ($order) {
            case 'old':
                $sortField = 'createdAt';
                $sortOrder = 'asc';

                break;

            case 'last':
                $sortField = 'createdAt';
                $sortOrder = 'desc';

                break;

            case 'old-published':
                $sortField = 'publishedAt';
                $sortOrder = 'asc';

                break;

            case 'last-published':
                $sortField = 'publishedAt';
                $sortOrder = 'desc';

                break;

            case 'votes':
                return [
                    'countByStep.votes' => [
                        'order' => 'desc',
                        'nested_path' => 'countByStep',
                        'nested_filter' => ['term' => ['countByStep.step.id' => $stepId]],
                    ],
                    'createdAt' => ['order' => 'desc'],
                ];

            case 'points':
                return [
                    'countByStep.points' => [
                        'order' => 'desc',
                        'nested_path' => 'countByStep',
                        'nested_filter' => ['term' => ['countByStep.step.id' => $stepId]],
                    ],
                    'createdAt' => ['order' => 'desc'],
                ];

            case 'least-votes':
                return [
                    'countByStep.votes' => [
                        'order' => 'asc',
                        'nested_path' => 'countByStep',
                        'nested_filter' => ['term' => ['countByStep.step.id' => $stepId]],
                    ],
                    'createdAt' => ['order' => 'desc'],
                ];

            case 'least-points':
                return [
                    'countByStep.points' => [
                        'order' => 'asc',
                        'nested_path' => 'countByStep',
                        'nested_filter' => ['term' => ['countByStep.step.id' => $stepId]],
                    ],
                    'createdAt' => ['order' => 'desc'],
                ];

            case 'comments':
                return [
                    'commentsCount' => ['order' => 'desc'],
                    'createdAt' => ['order' => 'desc'],
                ];

            case 'last-revisions':
                return [
                    'revisions.createdAt' => [
                        'order' => 'desc',
                        'nested_path' => 'revisions',
                    ],
                ];

            case 'old-revisions':
                return [
                    'revisions.createdAt' => [
                        'order' => 'asc',
                        'nested_path' => 'revisions',
                    ],
                ];

            case 'expensive':
                return [
                    'estimation' => ['order' => 'desc'],
                    'createdAt' => ['order' => 'desc'],
                ];

            case 'cheap':
                return [
                    'estimation' => ['order' => 'asc'],
                    'createdAt' => ['order' => 'desc'],
                ];

            case 'category-asc':
                return [
                    'category.name' => ['order' => 'asc', 'unmapped_type' => 'long'],
                ];

            case 'category-desc':
                return [
                    'category.name' => ['order' => 'desc', 'unmapped_type' => 'long'],
                ];

            case 'district-asc':
                return [
                    'district.name.keyword' => ['order' => 'asc', 'unmapped_type' => 'long'],
                ];

            case 'district-desc':
                return [
                    'district.name.keyword' => ['order' => 'desc', 'unmapped_type' => 'long'],
                ];

            case 'least-messages-received':
                return [
                    'statistics.nbrOfMessagesSentToAuthor' => [
                        'order' => 'asc',
                        'missing' => '_first',
                    ],
                ];

            case 'most-messages-received':
                return [
                    'statistics.nbrOfMessagesSentToAuthor' => [
                        'order' => 'desc',
                        'missing' => '_last',
                    ],
                ];

            default:
                throw new \RuntimeException(message: 'Unknown order: ' . $order);
        }

        return [$sortField => ['order' => $sortOrder]];
    }

    /**
     * @param array<string, mixed> $providedFilters
     *
     * @return array<string, mixed>
     */
    private function getFilters(array $providedFilters): array
    {
        $filters = [];
        $filters['draft'] = false;
        $filters['published'] = true;

        if (isset($providedFilters['trashedStatus'])) {
            if (ProposalTrashedStatus::TRASHED === $providedFilters['trashedStatus']) {
                $filters['trashed'] = true;
            } elseif (ProposalTrashedStatus::NOT_TRASHED === $providedFilters['trashedStatus']) {
                $filters['trashed'] = false;
            }
        }

        if (isset($providedFilters['step'])) {
            $globalId = GlobalId::fromGlobalId(globalId: $providedFilters['step']);
            // A step wan either be a CollectStep or a SelectionStep.
            if ('CollectStep' === $globalId['type']) {
                $filters['step.id'] = $globalId['id'];
            } elseif ('SelectionStep' === $globalId['type']) {
                $filters['selections.step.id'] = $globalId['id'];
                if (isset($providedFilters['status'])) {
                    $filters['selections.status.id'] = $providedFilters['status'];
                }
            }
        }

        if (isset($providedFilters['selectionStep']) && !empty($providedFilters['selectionStep'])) {
            $filters['selections.step.id'] = $providedFilters['selectionStep'];
            if (isset($providedFilters['status'])) {
                $filters['selections.status.id'] = $providedFilters['status'];
            }
        }

        if (
            isset($providedFilters['status'])
            && !isset($filters['selections.status.id'])
            && Search::NONE_VALUE !== $providedFilters['status']
        ) {
            $filters['status.id'] = $providedFilters['status'];
        }

        if (isset($providedFilters['proposalForm'])) {
            $filters['proposalForm.id'] = $providedFilters['proposalForm'];
        }
        if (
            isset($providedFilters['district'])
            && Search::NONE_VALUE !== $providedFilters['district']
        ) {
            $filters['district.id'] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $providedFilters['district'])[
                'id'
            ];
        }

        if (isset($providedFilters['theme'])) {
            $filters['theme.id'] = $providedFilters['theme'];
        }

        if (isset($providedFilters['types'])) {
            $filters['author.userType.id'] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $providedFilters['types'])['id'];
        }
        if (
            isset($providedFilters['category'])
            && Search::NONE_VALUE !== $providedFilters['category']
        ) {
            $filters['category.id'] = $providedFilters['category'];
        }
        if (isset($providedFilters['author'])) {
            $filters['author.id'] = $providedFilters['author'];
        }
        if (isset($providedFilters['published'])) {
            $filters['published'] = $providedFilters['published'];
        }
        if (isset($providedFilters['includeDraft']) && true === $providedFilters['includeDraft']) {
            unset($filters['draft'], $filters['published']);
        }
        if (true === ($providedFilters['excludePendingModeration'] ?? false)) {
            $filters['excludePendingModeration'] = true;
        }
        if (isset($providedFilters['analysts'])) {
            $filters['proposalAnalysts.analyst.id'] = $providedFilters['analysts'];
        }
        if (isset($providedFilters['supervisor'])) {
            $filters['supervisor.id'] = $providedFilters['supervisor'];
        }
        if (isset($providedFilters['decisionMaker'])) {
            $filters['decisionMaker.id'] = $providedFilters['decisionMaker'];
        }
        if (isset($providedFilters['visible'])) {
            $filters['visible'] = $providedFilters['visible'];

            if (isset($providedFilters['organizationId'])) {
                $filters['organizationId'] = $providedFilters['organizationId'];
            }
        }

        if (isset($providedFilters['state'])) {
            switch ($providedFilters['state']) {
                case ProposalsState::ALL:
                    $filters['draft'] = true;
                    $filters['published'] = true;
                    $filters['trashed'] = true;

                    break;

                case ProposalsState::DRAFT:
                    $filters['draft'] = true;
                    unset($filters['published'], $filters['trashed']);
                    $filters['archived'] = false;

                    break;

                case ProposalsState::TRASHED:
                    $filters['draft'] = false;
                    unset($filters['published']);
                    $filters['trashed'] = true;
                    $filters['archived'] = false;

                    break;

                case ProposalsState::PUBLISHED:
                    $filters['draft'] = false;
                    $filters['published'] = true;
                    $filters['trashed'] = false;
                    $filters['archived'] = false;

                    break;

                case ProposalsState::ARCHIVED:
                    $filters['draft'] = false;
                    $filters['published'] = true;
                    $filters['trashed'] = false;
                    $filters['archived'] = true;

                    break;

                case ProposalsState::TO_MODERATE:
                    $filters['requiresPriorModeration'] = true;
                    $filters['author.isEmailConfirmed'] = true;
                    $filters['draft'] = false;
                    $filters['published'] = false;
                    $filters['trashed'] = false;
                    $filters['archived'] = false;

                    break;
            }
        }

        if (isset($providedFilters['progressStatus'])) {
            $filters['progressStatus'] = $providedFilters['progressStatus'];
        }

        return $filters;
    }

    private function applyInaplicableFilters(BoolQuery $boolQuery, array &$filters): void
    {
        $inapplicableFilters = ['district', 'category', 'status', 'theme'];
        $existsFilters = [];
        foreach ($inapplicableFilters as $inapplicableFilter) {
            if (
                isset($filters[$inapplicableFilter])
                && Search::NONE_VALUE === $filters[$inapplicableFilter]
            ) {
                $existsFilters[] = new Query\Exists(field: $inapplicableFilter);
                unset($filters[$inapplicableFilter]);
            }
        }
        if (!empty($existsFilters)) {
            foreach ($existsFilters as $existsFilter) {
                $boolQuery->addMustNot(args: $existsFilter);
            }
        }
    }

    /**
     * Removes only proposals that are awaiting a prior-moderation decision.
     * Other unpublished states, especially moderation refusals, remain selectable for exports.
     *
     * @param array<string, mixed> $filters
     */
    private function excludePendingModeration(BoolQuery $boolQuery, array &$filters): void
    {
        if (true !== ($filters['excludePendingModeration'] ?? false)) {
            return;
        }

        unset($filters['excludePendingModeration']);

        $boolQuery->addMustNot(args: $this->getPendingModerationQuery());
    }

    private function restrictPendingModeration(BoolQuery $query): void
    {
        $viewer = $this->tokenStorage->getToken()?->getUser();
        if ($viewer instanceof User && $viewer->isAdmin()) {
            return;
        }

        $hiddenPending = $this->getPendingModerationQuery();
        if ($viewer instanceof User) {
            $hiddenPending->addMustNot(args: new Term(term: ['author.id' => ['value' => $viewer->getId()]]));
        }
        $query->addMustNot(args: $hiddenPending);
    }

    private function getPendingModerationQuery(): BoolQuery
    {
        $pendingModerationQuery = new BoolQuery();
        $pendingModerationQuery->addMust(args: new Term(term: ['requiresPriorModeration' => ['value' => true]]));
        $pendingModerationQuery->addMust(args: new Term(term: ['published' => ['value' => false]]));
        $pendingModerationQuery->addMust(args: new Term(term: ['draft' => ['value' => false]]));
        $pendingModerationQuery->addMust(args: new Term(term: ['trashed' => ['value' => false]]));
        $pendingModerationQuery->addMust(args: new Term(term: ['archived' => ['value' => false]]));

        return $pendingModerationQuery;
    }

    private function excludeMissingRequirementsProposals(BoolQuery $boolQuery): void
    {
        $boolQuery->addMustNot(
            args: new Term(term: [
                'completionStatus' => [
                    'value' => ContributionCompletionStatus::MISSING_REQUIREMENTS,
                ],
            ])
        );
    }

    private function searchTermsInMultipleNestedFields(BoolQuery $boolQuery, array $terms, array $searchFields = self::SEARCH_FIELDS): void
    {
        $nestedBoostedFields = $this->formatFieldsBoosts(fields: self::NESTED_SEARCH_FIELDS);
        $boostedFields = $this->formatFieldsBoosts(fields: $searchFields);

        $boolSubQuery = new BoolQuery();
        foreach ($terms as $term) {
            $boolSubQuery->addShould(
                args: (new Query\MultiMatch())
                    ->setFields(fields: $boostedFields)
                    ->setQuery(query: $term)
                    ->setType(type: 'phrase_prefix')
            );

            $boolSubQuery->addShould(
                args: (new Query\Nested())->setPath(path: 'responses')->setQuery(
                    query: (new BoolQuery())->addMust(
                        args: (new Query\MultiMatch())
                            ->setFields(fields: $nestedBoostedFields)
                            ->setQuery(query: $term)
                            ->setType(type: 'phrase_prefix')
                    )
                )
            );
        }

        $boolQuery->addMust(
            args: $boolSubQuery
        );
    }

    private function applyExcludeViewerVotesFilter(BoolQuery $boolQuery): void
    {
        $user = $this->tokenStorage->getToken()->getUser();
        if (!$user instanceof User) {
            return;
        }
        $boolQuery->addMustNot(args: new Term(term: ['selection_votes.user.id' => $user->getId()]));
    }

    private function getGeoBoundingBoxFilter(array $geoBoundingBox): GeoBoundingBox
    {
        $topLeft = $geoBoundingBox['topLeft'];
        $bottomRight = $geoBoundingBox['bottomRight'];

        return new GeoBoundingBox(key: 'location', coordinates: [
            ['lat' => $topLeft['lat'], 'lon' => $topLeft['lng']],
            ['lat' => $bottomRight['lat'], 'lon' => $bottomRight['lng']],
        ]);
    }
}
