<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\SortField;
use Capco\AppBundle\Enum\UserOrderField;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Repository\ProposalStepPaperVoteCounterRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\UserBundle\Entity\UserType;
use Capco\UserBundle\Repository\UserRepository;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\Range;
use Elastica\Query\Term;
use Elastica\ResultSet;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UserSearch extends Search
{
    public const SEARCH_FIELDS = ['username', 'username.std', 'email'];

    public function __construct(
        Index $index,
        private readonly UserRepository $userRepo,
        private readonly EventSearch $eventSearch,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ReplyRepository $replyRepository,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalStepPaperVoteCounterRepository $paperVoteCounterRepository
    ) {
        parent::__construct(index: $index);
        $this->type = 'user';
    }

    public function getRegisteredUsers(
        int $pagination,
        int $page,
        ?string $sort = null,
        $type = null
    ): array {
        $boolQuery = new Query\BoolQuery();
        if (null !== $type && UserType::FILTER_ALL !== $type) {
            $boolQuery->addFilter(filter: new Term(term: ['userType.id' => ['value' => $type->getId()]]));
        }
        $boolQuery->addFilter(filter: new Term(term: ['enabled' => true]));

        $query = new Query();
        $query->setQuery(query: $boolQuery);
        if ('activity' === $sort) {
            $query->setSort(sortArgs: [
                'totalParticipationsCount' => [
                    'order' => 'DESC',
                ],
                'createdAt' => [
                    'order' => 'desc',
                ],
            ]);
        } else {
            $query->addSort(sort: [
                'createdAt' => ['order' => 'DESC'],
            ]);
        }

        if ($pagination > 0) {
            $query->setFrom(from: ($page - 1) * $pagination)->setSize(size: $pagination);
        }
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);

        return [
            'results' => $this->getHydratedResultsFromResultSet(repository: $this->userRepo, resultSet: $resultSet),
            'totalCount' => $resultSet->getTotalHits(),
        ];
    }

    public function getAllUsers(
        int $limit,
        array $orderBy,
        ?string $cursor = null,
        bool $showSuperAdmin = false,
        bool $includeDisabled = false,
        ?bool $emailConfirmed = null,
        ?bool $consentInternalCommunication = null,
        ?bool $onlyProjectAdmins = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = new Query\BoolQuery();
        if (!$showSuperAdmin) {
            $queryString = new Query\QueryString();
            $queryString->setQuery(query: 'ROLE_SUPER_ADMIN');
            $queryString->setFields(fields: ['roles']);
            $boolQuery->addMustNot(args: $queryString);
        }
        if (!$includeDisabled) {
            $boolQuery->addFilter(filter: new Term(term: ['enabled' => !$includeDisabled]));
        }
        if (null !== $emailConfirmed) {
            $boolQuery->addFilter(filter: new Term(term: ['isEmailConfirmed' => $emailConfirmed]));
        }
        if (null !== $consentInternalCommunication) {
            $boolQuery->addFilter(
                filter: new Term(term: ['isConsentInternalCommunication' => $consentInternalCommunication])
            );
        }

        if (null !== $onlyProjectAdmins) {
            $boolQuery->addFilter(filter: new Term(term: ['isOnlyProjectAdmin' => $onlyProjectAdmins]));
        }

        $query = new Query();
        $query->setQuery(query: $boolQuery);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);

        $query->addSort(sort: $this->getUserSort(orderBy: $orderBy));
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $response);

        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->userRepo, resultSet: $response),
            cursors: $cursors,
            totalCount: $response->getTotalHits()
        );
    }

    public function searchAllUsers(
        $terms = null,
        ?array $notInIds = [],
        bool $authorsOfEventOnly = false,
        bool $onlyUsers = false,
        bool $isMediatorCompliant = false
    ): array {
        $query = new Query\BoolQuery();
        $query->addFilter(filter: new Term(term: ['enabled' => true]));

        if ($terms && $authorsOfEventOnly) {
            $authorIds = $this->eventSearch->getAllIdsOfAuthorOfEvent(terms: $terms);
            $users = $this->getHydratedResults(repository: $this->userRepo, ids: $authorIds);

            if ($onlyUsers) {
                return $users;
            }

            return [
                'users' => $users,
                'count' => \count(value: $authorIds),
            ];
        }

        if ($terms) {
            $query = $this->searchTermsInMultipleFields(
                query: $query,
                fields: self::SEARCH_FIELDS,
                terms: $terms,
                type: 'phrase_prefix'
            );
        }

        if (null !== $notInIds && \count(value: $notInIds) > 0) {
            $query = $this->searchNotInTermsForField(query: $query, fieldName: 'id', terms: array_filter(array: $notInIds));
        }

        if ($isMediatorCompliant) {
            $query->addFilter(filter: new Term(term: ['isOnlyUser' => true]));
            $query->addMustNot(args: new Query\Exists(field: 'organizationId'));
            $query->addMustNot(args: new Term(term: ['roles' => 'ROLE_MEDIATOR']));
        }

        $realQuery = Query::create(query: $query);
        $this->addObjectTypeFilter(query: $realQuery);
        $realQuery->setTrackTotalHits();

        $resultSet = $this->index->search(query: $realQuery);
        $users = $this->getHydratedResultsFromResultSet(repository: $this->userRepo, resultSet: $resultSet);

        if ($onlyUsers) {
            return $users;
        }

        return [
            'users' => $users,
            'count' => $resultSet->getTotalHits(),
        ];
    }

    public function searchUsers(
        $terms = null,
        ?array $fields = [],
        ?array $notInIds = [],
        bool $onlyUsers = false
    ): array {
        $query = new Query\BoolQuery();
        $query->addFilter(filter: new Term(term: ['enabled' => true]));
        if ($terms) {
            $query = $this->searchTermsInMultipleFields(query: $query, fields: $fields, terms: $terms, type: 'best_fields');
        }
        if (\count(value: $notInIds) > 0) {
            $query = $this->searchNotInTermsForField(query: $query, fieldName: 'id', terms: $notInIds);
        }

        $realQuery = Query::create(query: $query);
        $this->addObjectTypeFilter(query: $realQuery, type: $this->type);
        $realQuery->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query, options: 300);
        $users = $this->getHydratedResultsFromResultSet(repository: $this->userRepo, resultSet: $resultSet);

        if ($onlyUsers) {
            return $users;
        }

        return [
            'users' => $users,
            'count' => $resultSet->getTotalHits(),
        ];
    }

    /**
     * @param array<string, mixed> $orderBy
     * @param array<string, mixed> $providedFilters
     */
    public function getContributorByProject(
        Project $project,
        array $orderBy,
        array $providedFilters = [],
        int $limit = 100,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $sort = [];
        $boolQuery = new Query\BoolQuery();
        $boolQuery->addFilter(filter: new Term(term: ['enabled' => true]));

        if (isset($providedFilters['step'])) {
            $nestedQueryStep = new Query\Nested();
            $nestedQueryStep->setPath(path: 'participationsCountByStep');
            $nestedQueryStep->setQuery(
                query: (new Query\BoolQuery())
                    ->addFilter(
                        filter: new Term(term: ['participationsCountByStep.step.id' => $providedFilters['step']])
                    )
                    ->addFilter(filter: new Range(fieldName: 'participationsCountByStep.count', args: ['gt' => 0]))
            );
            $boolQuery->addFilter(filter: $nestedQueryStep);
            if (
                !empty($orderBy)
                && $orderBy['direction']
                && UserOrderField::ACTIVITY === $orderBy['field']
            ) {
                $sort = [
                    'participationsCountByStep.count' => [
                        'order' => strtolower(string: (string) $orderBy['direction']),
                        'nested' => [
                            'path' => 'participationsCountByStep',
                            'filter' => [
                                'term' => [
                                    'participationsCountByStep.step.id' => $providedFilters['step'],
                                ],
                            ],
                        ],
                    ],
                    'id' => new \stdClass(),
                ];
            }
        } else {
            $nestedQueryProject = new Query\Nested();
            $nestedQueryProject->setPath(path: 'participationsCountByProject');
            $nestedQueryProject->setQuery(
                query: (new Query\BoolQuery())
                    ->addFilter(
                        filter: new Term(term: [
                            'participationsCountByProject.project.id' => $project->getId(),
                        ])
                    )
                    ->addFilter(filter: new Range(fieldName: 'participationsCountByProject.count', args: ['gt' => 0]))
            );

            $boolQuery->addFilter(filter: $nestedQueryProject);
        }

        // add search query that match provided term with selected fields.
        if (isset($providedFilters['term'])) {
            $multiMatchQueryFields = ['username', 'lastname', 'firstname'];
            if ($this->authorizationChecker->isGranted(UserRole::ROLE_ADMIN)) {
                $multiMatchQueryFields[] = 'email';
            }
            $boolQuery->addMust(
                args: (new Query\MultiMatch())
                    ->setQuery(query: $providedFilters['term'])
                    ->setType(type: 'phrase_prefix')
                    ->setFields(fields: $multiMatchQueryFields)
            );
            $sort = [
                '_score' => [
                    'order' => 'desc',
                ],
                'id' => new \stdClass(),
            ];
        }

        if (isset($providedFilters['vip'])) {
            $boolQuery->addFilter(filter: new Term(term: ['vip' => $providedFilters['vip']]));
        }
        if (isset($providedFilters['userType'])) {
            $boolQuery->addFilter(filter: new Term(term: ['userType.id' => $providedFilters['userType']]));
        }
        if (isset($providedFilters['emailConfirmed']) && $providedFilters['emailConfirmed']) {
            $boolQuery->addFilter(filter: new Term(term: ['isEmailConfirmed' => true]));
        }
        if (
            isset($providedFilters['consentInternalCommunication'])
            && $providedFilters['consentInternalCommunication']
        ) {
            $boolQuery->addFilter(filter: new Term(term: ['isConsentInternalCommunication' => true]));
        }

        $query = new Query(query: $boolQuery);
        if (
            empty($sort)
            && !empty($orderBy)
            && $orderBy['direction']
            && UserOrderField::ACTIVITY === $orderBy['field']
        ) {
            $sort = [
                'participationsCountByProject.count' => [
                    'order' => strtolower(string: (string) $orderBy['direction']),
                    'nested' => [
                        'path' => 'participationsCountByProject',
                        'filter' => [
                            'term' => [
                                'participationsCountByProject.project.id' => $project->getId(),
                            ],
                        ],
                    ],
                ],
                'id' => new \stdClass(),
            ];
        }

        $query->setSort(
            sortArgs: empty($sort)
                ? [
                    !empty($orderBy) && $orderBy['field']
                        ? SortField::SORT_FIELD[$orderBy['field']]
                        : 'createdAt' => [
                            'order' => !empty($orderBy) && $orderBy['direction']
                                    ? OrderDirection::SORT_DIRECTION[$orderBy['direction']]
                                    : 'DESC',
                        ],
                    'id' => new \stdClass(),
                ]
                : $sort
        );
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id'])->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return $this->getData(cursors: $cursors, response: $resultSet);
    }

    public function getContributorByStep(
        AbstractStep $step,
        int $limit = 100,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $nestedQuery = new Query\Nested();
        $nestedQuery->setPath(path: 'participationsCountByStep');
        $boolQuery = new Query\BoolQuery();
        $boolQuery->addFilter(filter: new Term(term: ['participationsCountByStep.step.id' => $step->getId()]));
        $boolQuery->addFilter(filter: new Range(fieldName: 'participationsCountByStep.count', args: ['gt' => 0]));
        $nestedQuery->setQuery(query: $boolQuery);
        $query = new Query(query: $nestedQuery);
        $query->setSort(sortArgs: [
            'participationsCountByStep.count' => [
                'order' => 'desc',
                'nested' => [
                    'path' => 'participationsCountByStep',
                    'filter' => [
                        'term' => ['participationsCountByStep.step.id' => $step->getId()],
                    ],
                ],
            ],
            'createdAt' => [
                'order' => 'desc',
            ],
        ]);

        $query->setSize(size: $limit);

        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id']);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return $this->getData(cursors: $cursors, response: $resultSet);
    }

    public function getContributorsByConsultation(
        Consultation $consultation,
        int $limit,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $nestedQuery = new Query\Nested();
        $nestedQuery->setPath(path: 'participationsCountByConsultation');
        $boolQuery = new Query\BoolQuery();
        $boolQuery->addFilter(
            filter: new Term(term: [
                'participationsCountByConsultation.consultation.id' => $consultation->getId(),
            ])
        );
        $boolQuery->addFilter(filter: new Range(fieldName: 'participationsCountByConsultation.count', args: ['gt' => 0]));
        $nestedQuery->setQuery(query: $boolQuery);
        $query = new Query(query: $nestedQuery);

        $query->setSort(sortArgs: [
            'createdAt' => [
                'order' => 'desc',
            ],
        ]);

        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return $this->getData(cursors: $cursors, response: $resultSet);
    }

    public function getAllContributors(int $offset, int $limit): array
    {
        $boolQuery = new Query\BoolQuery();
        $boolQuery->addFilter(filter: new Range(fieldName: 'totalParticipationsCount', args: ['gt' => 0]));
        $boolQuery->addFilter(filter: new Term(term: ['enabled' => true]));

        $query = new Query(query: $boolQuery);
        $query->setSort(sortArgs: [
            'totalParticipationsCount' => [
                'order' => 'desc',
            ],
            'createdAt' => [
                'order' => 'desc',
            ],
        ]);

        $query
            ->setFrom(from: $offset)
            ->setSize(size: $limit)
            ->setSource(params: ['id'])
        ;
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);

        $questionnaireAnonymousRepliesCount = $this->getAnonymousQuestionnaireRepliesCount();
        $proposalSmsAnonymousVotesCount = $this->getProposalSmsAnonymousVotesCount();
        $paperVotesCount = $this->getPaperVotesCount();

        $totalCount
            = $resultSet->getTotalHits()
            + $questionnaireAnonymousRepliesCount
            + $proposalSmsAnonymousVotesCount
            + $paperVotesCount;

        return [
            'results' => $this->getHydratedResultsFromResultSet(repository: $this->userRepo, resultSet: $resultSet),
            'totalCount' => $totalCount,
        ];
    }

    private function getAnonymousQuestionnaireRepliesCount(): int
    {
        return $this->replyRepository->countAnonymous();
    }

    private function getProposalSmsAnonymousVotesCount(): int
    {
        $selectionTotalCount = $this->proposalSelectionVoteRepository->countAll();
        $collectTotalCount = $this->proposalCollectVoteRepository->countAll();

        return $selectionTotalCount + $collectTotalCount;
    }

    private function getPaperVotesCount(): int
    {
        return $this->paperVoteCounterRepository->countAll();
    }

    private function getData(array $cursors, ResultSet $response): ElasticsearchPaginatedResult
    {
        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->userRepo, resultSet: $response),
            cursors: $cursors,
            totalCount: $response->getTotalHits()
        );
    }

    /**
     * @param array<string, mixed> $orderBy
     */
    private function getUserSort(array $orderBy): array
    {
        $sortField = match ($orderBy['field']) {
            SortField::CREATED_AT => SortField::SORT_FIELD[SortField::CREATED_AT],
            default => throw new \RuntimeException(message: "Unknown order: {$orderBy}"),
        };

        return [$sortField => ['order' => $orderBy['direction']], 'id' => new \stdClass()];
    }
}
