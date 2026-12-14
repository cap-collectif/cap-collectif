<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\SortField;
use Capco\AppBundle\Enum\UserOrderField;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\UserBundle\Repository\UserRepository;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Range;
use Elastica\Query\Term;
use Elastica\ResultSet;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class ContributorSearch extends Search
{
    public function __construct(
        Index $index,
        private readonly UserRepository $userRepository,
        private readonly ParticipantRepository $participantRepository,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {
        parent::__construct(index: $index);
    }

    /**
     * @param array<string, mixed> $orderBy
     * @param array<string, mixed> $providedFilters
     */
    public function getContributorsByProject(
        Project $project,
        array $orderBy,
        array $providedFilters = [],
        int $limit = 100,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $sort = [];
        $boolQuery = new BoolQuery();

        // Query both user and participant types
        // For users: require enabled=true
        // For participants: no such requirement (they don't have enabled field)
        $userCondition = (new BoolQuery())
            ->addFilter(filter: new Term(term: ['objectType' => 'user']))
            ->addFilter(filter: new Term(term: ['enabled' => true]))
        ;

        $participantCondition = (new BoolQuery())
            ->addFilter(filter: new Term(term: ['objectType' => 'participant']))
        ;

        $typeConditions = (new BoolQuery())
            ->addShould(args: $userCondition)
            ->addShould(args: $participantCondition)
            ->setMinimumShouldMatch(minimum: 1)
        ;

        $boolQuery->addFilter(filter: $typeConditions);

        if (isset($providedFilters['step'])) {
            $nestedQueryStep = new Query\Nested();
            $nestedQueryStep->setPath(path: 'participationsCountByStep');
            $nestedQueryStep->setQuery(
                query: (new BoolQuery())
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
                    '_id' => new \stdClass(),
                ];
            }
        } else {
            $nestedQueryProject = new Query\Nested();
            $nestedQueryProject->setPath(path: 'participationsCountByProject');
            $nestedQueryProject->setQuery(
                query: (new BoolQuery())
                    ->addFilter(
                        filter: new Term(term: [
                            'participationsCountByProject.project.id' => $project->getId(),
                        ])
                    )
                    ->addFilter(filter: new Range(fieldName: 'participationsCountByProject.count', args: ['gt' => 0]))
            );

            $boolQuery->addFilter(filter: $nestedQueryProject);
        }

        // Add search query that matches provided term with selected fields.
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
                '_id' => new \stdClass(),
            ];
        }

        // User-specific filters (vip, userType) - these only apply to users
        if (isset($providedFilters['vip'])) {
            $vipCondition = (new BoolQuery())
                ->addShould(
                    args: (new BoolQuery())
                        ->addFilter(filter: new Term(term: ['objectType' => 'user']))
                        ->addFilter(filter: new Term(term: ['vip' => $providedFilters['vip']]))
                )
                ->addShould(args: new Term(term: ['objectType' => 'participant']))
                ->setMinimumShouldMatch(minimum: 1)
            ;
            $boolQuery->addFilter(filter: $vipCondition);
        }

        if (isset($providedFilters['userType'])) {
            $userTypeCondition = (new BoolQuery())
                ->addShould(
                    args: (new BoolQuery())
                        ->addFilter(filter: new Term(term: ['objectType' => 'user']))
                        ->addFilter(filter: new Term(term: ['userType.id' => $providedFilters['userType']]))
                )
                ->addShould(args: new Term(term: ['objectType' => 'participant']))
                ->setMinimumShouldMatch(minimum: 1)
            ;
            $boolQuery->addFilter(filter: $userTypeCondition);
        }

        // Common filters (emailConfirmed, consentInternalCommunication) - apply to both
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
                '_id' => new \stdClass(),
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
                    '_id' => new \stdClass(),
                ]
                : $sort
        );
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id', 'objectType'])->setSize(size: $limit);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return $this->hydrateContributorResults(cursors: $cursors, resultSet: $resultSet);
    }

    /**
     * @param array<mixed> $cursors
     */
    private function hydrateContributorResults(array $cursors, ResultSet $resultSet): ElasticsearchPaginatedResult
    {
        $repositories = [
            'user' => $this->userRepository,
            'participant' => $this->participantRepository,
        ];

        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromRepositories(repositories: $repositories, set: $resultSet),
            cursors: $cursors,
            totalCount: $resultSet->getTotalHits()
        );
    }
}
