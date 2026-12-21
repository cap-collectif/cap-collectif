<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ContributionOrderField;
use Capco\AppBundle\Enum\ContributionType;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Elastica\Aggregation\Terms;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Term;
use Elastica\ResultSet;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class ContributionSearch extends Search
{
    final public const CONTRIBUTION_TYPE_CLASS_MAPPING = [
        ContributionType::COMMENT => Comment::class,
        ContributionType::OPINION => Opinion::class,
        ContributionType::OPINIONVERSION => OpinionVersion::class,
        ContributionType::ARGUMENT => Argument::class,
        ContributionType::DEBATEARGUMENT => DebateArgument::class,
        ContributionType::DEBATEANONYMOUSARGUMENT => DebateAnonymousArgument::class,
        ContributionType::SOURCE => Source::class,
        ContributionType::REPLY => Reply::class,
        ContributionType::PROPOSAL => Proposal::class,
    ];

    public function __construct(
        Index $index,
        private readonly EntityManagerInterface $entityManager,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess
    ) {
        parent::__construct(index: $index);
    }

    public function getSubmissionsByAuthor(Author $user, string $resultType): ResultSet
    {
        $boolQuery = (new BoolQuery())->addFilter(
            filter: new Term(term: ['author.id' => ['value' => $user->getId()]])
        );

        $this->applyContributionsFilters(
            query: $boolQuery,
            contributionTypes: $this->getTypesFilterByResultType(resultType: $resultType),
            inConsultation: false,
            includeTrashed: true
        );

        $query = new Query(query: $boolQuery);
        $query->setSize(size: 0);
        $query->addAggregation(
            agg: (new Terms(name: $resultType . 'ByProject'))
                ->setField(field: 'project.id')
                ->setSize(size: Search::BIG_INT_VALUE)
                ->addAggregation(
                    aggregation: $stepAggregation = (new Terms(name: $resultType . 'ByStep'))
                        ->setField(field: 'step.id')
                        ->setSize(size: Search::BIG_INT_VALUE)
                )
        );

        if ('participations' === $resultType) {
            $stepAggregation->addAggregation(
                aggregation: (new Terms(name: $resultType . 'ByConsultation'))
                    ->setField(field: 'consultation.id')
                    ->setSize(size: Search::BIG_INT_VALUE)
            );
        }
        $query->setTrackTotalHits(trackTotalHits: true);

        return $this->index->search(query: $query);
    }

    public function getUserContributions(
        User $user,
        int $limit,
        string $order,
        string $seed,
        ?string $contribuableId,
        ?string $type,
        ?string $cursor,
        array $filters = [],
        bool $includeTrashed = false,
        ?User $viewer = null,
        ?\ArrayObject $context = null
    ): ElasticsearchPaginatedResult {
        $inConsultation = true;
        $contributionTypes = null;
        $boolQuery = new BoolQuery();
        [$contribuableDecodedId, $contribuableType] = [
            GlobalId::fromGlobalId(globalId: $contribuableId)['id'],
            GlobalId::fromGlobalId(globalId: $contribuableId)['type'],
        ];
        $boolQuery->addFilter(filter: new Term(term: ['author.id' => ['value' => $user->getId()]]));

        if ($contribuableType) {
            switch ($contribuableType) {
                case 'Consultation':
                    $boolQuery
                        ->addFilter(
                            filter: new Term(term: [
                                'consultation.id' => ['value' => $contribuableDecodedId],
                            ])
                        )
                        ->addFilter(filter: new Query\Exists(field: 'consultation'))
                    ;

                    break;

                case 'Project':
                    $boolQuery
                        ->addFilter(
                            filter: new Term(term: ['project.id' => ['value' => $contribuableDecodedId]])
                        )
                        ->addFilter(filter: new Query\Exists(field: 'project'))
                    ;

                    break;

                case str_contains(haystack: (string) $contribuableType, needle: 'Step'):
                    $boolQuery
                        ->addFilter(
                            filter: new Term(term: ['step.id' => ['value' => $contribuableDecodedId]])
                        )
                        ->addFilter(filter: new Query\Exists(field: 'step'))
                    ;

                    break;

                default:
                    throw new UserError(message: 'The contribuableId "' . $contribuableId . '" does not match any Project, Step or Consultation');
            }
        }

        if (!empty($filters)) {
            foreach ($filters as $filter) {
                $boolQuery->addFilter(filter: new Term(term: $filter));
            }
        }

        if (
            $type
            && ($contributionClassName = self::CONTRIBUTION_TYPE_CLASS_MAPPING[strtoupper(string: $type)])
        ) {
            $contributionTypes = [$contributionClassName::getElasticsearchTypeName()];
        }

        $this->applyContributionsFilters(
            query: $boolQuery,
            contributionTypes: $contributionTypes,
            inConsultation: $inConsultation,
            includeTrashed: $includeTrashed
        );
        $this->resultsAccess->restrictContributionQuery(query: $boolQuery, viewer: $viewer, context: $context);
        $query = $this->createSortedQuery(order: $order, boolQuery: $boolQuery, seed: $seed);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $query->setSource(params: ['id', 'objectType']);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        if (0 === $limit && null === $cursor) {
            return new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: $response->getTotalHits());
        }

        return $this->getQueryOrderedResults(response: $response);
    }

    public function getContributionsByConsultation(
        string $consultationId,
        string $order,
        string $seed,
        int $limit,
        ?string $cursor = null,
        bool $includeTrashed = false
    ): ElasticsearchPaginatedResult {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Term(term: ['consultation.id' => $consultationId]))
            ->addFilter(filter: new Query\Exists(field: 'consultation'))
        ;

        $this->applyContributionsFilters(query: $boolQuery, contributionTypes: null, inConsultation: true, includeTrashed: $includeTrashed);
        $query = $this->createSortedQuery(order: $order, boolQuery: $boolQuery, seed: $seed);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id', 'objectType'])->setSize(size: $limit);
        $query->setTrackTotalHits(trackTotalHits: true);
        $response = $this->index->search(query: $query);
        if (0 === $limit && null === $cursor) {
            return new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: $response->getTotalHits());
        }

        return $this->getQueryOrderedResults(response: $response);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function getContributionsByProject(
        string $projectId,
        string $order,
        array $filters,
        int $limit,
        ?string $cursor = null,
        ?User $viewer = null,
        ?\ArrayObject $context = null,
        bool $countAll = false
    ): ElasticsearchPaginatedResult {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(filter: new Term(term: ['project.id' => $projectId]));
        $this->applyContributionsFilters(query: $boolQuery, contributionTypes: $filters['_type'], inConsultation: true, includeTrashed: true);
        unset($filters['_type']);

        if (!empty($filters)) {
            foreach ($filters as $key => $filter) {
                $boolQuery->addFilter(filter: new Term(term: [$key => ['value' => $filter]]));
            }
        }
        $boolQuery->addFilter(
            filter: (new BoolQuery())
                ->addShould(
                    args: (new BoolQuery())
                        ->addFilter(filter: new Query\Exists(field: 'opinionVersion'))
                        ->addFilter(filter: new Term(term: ['opinionVersion.published' => ['value' => true]]))
                )
                ->addShould(
                    args: (new BoolQuery())
                        ->addFilter(filter: new Query\Exists(field: 'opinion'))
                        ->addFilter(filter: new Term(term: ['opinion.published' => ['value' => true]]))
                )
                ->addShould(args: new Query\MatchAll())
        );

        if (!$countAll) {
            $this->resultsAccess->restrictContributionQuery(query: $boolQuery, viewer: $viewer, context: $context);
        }

        $query = new Query(query: $boolQuery);
        if ($order) {
            $query->setSort(sortArgs: [$this->getSort(order: $order), ['id' => new \stdClass()]]);
        }
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSize(size: $limit);
        $query->setTrackTotalHits(trackTotalHits: true);
        $query->setSource(params: ['id', 'objectType']);
        $response = $this->index->search(query: $query);

        if (0 === $limit && null === $cursor) {
            return new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: $response->getTotalHits());
        }

        return $this->getQueryOrderedResults(response: $response);
    }

    /** @param list<string> $objectTypes */
    public function getContributionsCountsByProject(
        string $projectId,
        array $objectTypes
    ): ResultSet {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(filter: new Term(term: ['project.id' => $projectId]));
        $this->applyContributionsFilters(query: $boolQuery, contributionTypes: $objectTypes, inConsultation: true, includeTrashed: true);

        $boolQuery->addFilter(
            filter: (new BoolQuery())->addShould(args: [
                (new BoolQuery())
                    ->addFilter(filter: new Query\Exists(field: 'opinion'))
                    ->addFilter(filter: new Term(term: ['opinion.published' => ['value' => true]])),
                (new BoolQuery())
                    ->addFilter(filter: new Query\Exists(field: 'opinionVersion'))
                    ->addFilter(filter: new Term(term: ['opinionVersion.published' => ['value' => true]])),
                new Query\MatchAll(),
            ])
        );

        $query = new Query(query: $boolQuery);
        $query->addAggregation(
            agg: (new Terms(name: 'contributionsCountsByType'))
                ->setField(field: 'objectType')
                ->setSize(size: Search::BIG_INT_VALUE)
        );
        $query->setSize(size: 0);
        $query->setTrackTotalHits(trackTotalHits: true);

        return $this->index->search(query: $query);
    }

    public static function findOrderFromFieldAndDirection(string $field, string $direction): string
    {
        $order = ContributionOrderField::RANDOM;

        switch ($field) {
            case ContributionOrderField::CREATED_AT:
                $order = 'last';
                if (OrderDirection::ASC === $direction) {
                    $order = 'old';
                }

                break;

            case ContributionOrderField::PUBLISHED_AT:
                $order = 'last-published';
                if (OrderDirection::ASC === $direction) {
                    $order = 'old-published';
                }

                break;

            case ContributionOrderField::COMMENT_COUNT:
                $order = 'comments';

                break;

            case ContributionOrderField::VOTE_COUNT:
                $order = 'voted';
                if (OrderDirection::ASC === $direction) {
                    $order = 'least-voted';
                }

                break;

            case ContributionOrderField::POPULAR:
                $order = 'popular';
                if (OrderDirection::ASC === $direction) {
                    $order = 'least-popular';
                }

                break;

            case ContributionOrderField::POSITION:
                $order = 'position';
                if (OrderDirection::ASC === $direction) {
                    $order = 'least-position';
                }

                break;
        }

        return $order;
    }

    /**
     * With new participation workflow we improve contributors counter by ignoring contributors which did not complete their votes
     * So we added a isCreatedBeforeWorkflow to keep track of votes that are created after the workflow
     * and only apply the isAccounted => true filter
     * For votes created before we do not apply the filter to keep existing counters.
     */
    public function addIsAccountedFilter(BoolQuery $query): void
    {
        $voteIsAccountedBoolQuery = (new BoolQuery())
            ->addFilter(filter: new Term(term: ['objectType' => ['value' => 'vote']]))
            ->addFilter(filter: new Term(term: ['isCreatedBeforeWorkflow' => ['value' => false]]))
            ->addFilter(filter: new Term(term: ['isAccounted' => ['value' => true]]))
        ;

        $voteNotAccountedBoolQuery = (new BoolQuery())
            ->addFilter(filter: new Term(term: ['objectType' => ['value' => 'vote']]))
            ->addFilter(filter: new Term(term: ['isCreatedBeforeWorkflow' => ['value' => true]]))
        ;

        $otherContributionsBoolQuery = (new BoolQuery())->addMustNot(args: new Term(term: ['objectType' => ['value' => 'vote']]));

        $query->addShould(args: $voteIsAccountedBoolQuery);
        $query->addShould(args: $voteNotAccountedBoolQuery);
        $query->addShould(args: $otherContributionsBoolQuery);

        $query->setMinimumShouldMatch(minimum: 1);
    }

    private function getQueryOrderedResults(ResultSet $response): ElasticsearchPaginatedResult
    {
        // Re-order results back in the order given by doctrine
        $contributions = ['results' => []];
        $cursors = $this->getCursors(resultSet: $response);
        foreach ($response->getResults() as $result) {
            $document = $result->getDocument();
            $contributions['types'][$document->get(key: 'objectType')][] = $document->get(key: 'id');
            $contributions['ids'][] = $document->get(key: 'id');
        }
        $count = $response->getResponse()->getData()['hits']['total']['value'];
        if (!empty($contributions['types'])) {
            foreach ($contributions['types'] as $type => $contributionsData) {
                if (ContributionType::isValid(value: strtoupper(string: $type))) {
                    $contributions['results'] = array_merge(
                        $contributions['results'],
                        $this->entityManager
                            ->getRepository(
                                self::CONTRIBUTION_TYPE_CLASS_MAPPING[strtoupper(string: $type)]
                            )
                            ->findBy(criteria: ['id' => $contributionsData])
                    );
                }
            }
            unset($contributions['types']);
        } else {
            return new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: $count);
        }

        $ids = $contributions['ids'];
        $results = $contributions['results'];
        usort(
            array: $results,
            callback: static fn ($a, $b) => array_search(needle: $a->getId(), haystack: $ids, strict: false) <=> array_search(needle: $b->getId(), haystack: $ids, strict: false)
        );

        return new ElasticsearchPaginatedResult(entities: $results, cursors: $cursors, totalCount: $count);
    }

    /** @param null|list<string> $contributionTypes */
    private function applyContributionsFilters(
        BoolQuery $query,
        ?array $contributionTypes = null,
        bool $inConsultation = false,
        bool $includeTrashed = false
    ): void {
        if ($contributionTypes && \in_array(needle: 'replyAnonymous', haystack: $contributionTypes)) {
            $query
                ->addFilter(filter: new Query\Terms(field: 'objectType', terms: ['reply']))
                ->addFilter(filter: new Term(term: ['replyType' => ['value' => 'replyAnonymous']]))
            ;
        } else {
            $query->addFilter(
                filter: new Query\Terms(
                    field: 'objectType',
                    terms: $contributionTypes ?: $this->getContributionElasticsearchTypes(inConsultation: $inConsultation)
                )
            );
        }

        $query
            ->addMustNot(args: new Term(term: ['published' => ['value' => false]]))
            ->addMustNot(args: new Query\Exists(field: 'comment'))
            ->addMustNot(args: new Term(term: ['draft' => ['value' => true]]))
            ->addMustNot(args: new Term(term: ['completionStatus' => ['value' => ContributionCompletionStatus::MISSING_REQUIREMENTS]]))
        ;

        $this->addIsAccountedFilter(query: $query);

        if (!$includeTrashed) {
            $query->addMustNot(args: new Query\Exists(field: 'trashedAt'));
        }
    }

    /**
     * @return non-empty-list<string>
     */
    private function getContributionElasticsearchTypes(bool $inConsultation = false): array
    {
        $types = [
            Opinion::getElasticsearchTypeName(),
            OpinionVersion::getElasticsearchTypeName(),
            Argument::getElasticsearchTypeName(),
            DebateArgument::getElasticsearchTypeName(),
            DebateAnonymousArgument::getElasticsearchTypeName(),
            Source::getElasticsearchTypeName(),
            Proposal::getElasticsearchTypeName(),
            Reply::getElasticsearchTypeName(),
        ];

        if (!$inConsultation) {
            $types[] = AbstractVote::getElasticsearchTypeName();
        }

        return $types;
    }

    private function createSortedQuery(
        string $order,
        BoolQuery $boolQuery,
        string $seed
    ): Query {
        if (ContributionOrderField::RANDOM === strtoupper(string: $order)) {
            $query = $this->getRandomSortedQuery(query: $boolQuery, seed: $seed);
            $query->setSort(sortArgs: ['_score' => new \stdClass(), 'id' => new \stdClass()]);
        } else {
            $query = new Query(query: $boolQuery);
            if ($order) {
                $query->setSort(sortArgs: [$this->getSort(order: $order), ['id' => new \stdClass()]]);
            }
        }

        return $query;
    }

    /**
     * @return non-empty-list<string>
     */
    private function getTypesFilterByResultType(string $resultType): array
    {
        if ('participations' === $resultType) {
            return [
                Opinion::getElasticsearchTypeName(),
                OpinionVersion::getElasticsearchTypeName(),
                Argument::getElasticsearchTypeName(),
                DebateArgument::getElasticsearchTypeName(),
                DebateAnonymousArgument::getElasticsearchTypeName(),
                Source::getElasticsearchTypeName(),
                Proposal::getElasticsearchTypeName(),
                Reply::getElasticsearchTypeName(),
                AbstractVote::getElasticsearchTypeName(),
            ];
        }

        if ('contributions' === $resultType) {
            return [
                Opinion::getElasticsearchTypeName(),
                OpinionVersion::getElasticsearchTypeName(),
                Argument::getElasticsearchTypeName(),
                DebateArgument::getElasticsearchTypeName(),
                DebateAnonymousArgument::getElasticsearchTypeName(),
                Source::getElasticsearchTypeName(),
                Proposal::getElasticsearchTypeName(),
                Reply::getElasticsearchTypeName(),
            ];
        }

        if ('votes' === $resultType) {
            return [AbstractVote::getElasticsearchTypeName()];
        }

        throw new \RuntimeException(message: 'The provided result type did not match any conditions.');
    }
}
