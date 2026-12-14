<?php

namespace Capco\AppBundle\Search;

use Capco\AdminBundle\Timezone\GlobalConfigurationTimeZoneDetector;
use Elastica\Aggregation\Cardinality;
use Elastica\Aggregation\DateHistogram;
use Elastica\Aggregation\Terms;
use Elastica\Client;
use Elastica\Exception\Connection\HttpException;
use Elastica\Index;
use Elastica\Multi\Search;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Range;
use Elastica\ResultSet;
use Psr\Log\LoggerInterface;

class AnalyticsSearch
{
    private const CONTRIBUTION_TYPES = [
        'reply',
        'proposal',
        'comment',
        'opinion',
        'opinionVersion',
        'argument',
        'debateArgument',
        'debateAnonymousArgument',
        'source',
    ];

    public function __construct(
        private readonly Index $index,
        private readonly LoggerInterface $logger,
        private readonly GlobalConfigurationTimeZoneDetector $timezoneDetector
    ) {}

    public function getInternalAnalyticsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        int $topContributorsCount,
        array $requestedFields,
        ?string $projectId = null
    ): \Elastica\Multi\ResultSet {
        $multiSearchQuery = new Search(client: $this->getClient());
        $searchQueries = [
            'registrations' => $this->createUserRegistrationsQuery(start: $start, end: $end),
            'contributors' => $this->createContributorsQuery(start: $start, end: $end, projectId: $projectId),
            'votes' => $this->createVotesQuery(start: $start, end: $end, projectId: $projectId),
            'comments' => $this->createCommentsQuery(start: $start, end: $end, projectId: $projectId),
            'contributions' => $this->createContributionsQuery(start: $start, end: $end, projectId: $projectId),
            'followers' => $this->createFollowersQuery(start: $start, end: $end, projectId: $projectId),
            'topContributors' => $this->createTopContributorsQuery(
                start: $start,
                end: $end,
                topContributorsCount: $topContributorsCount,
                projectId: $projectId
            ),
            'anonymousContributors' => $this->createAnonymousContributorsQuery(
                start: $start,
                end: $end,
                projectId: $projectId
            ),
            'mostUsedProposalCategories' => $this->createMostUsedProposalCategoriesQuery(
                start: $start,
                end: $end,
                projectId: $projectId
            ),
        ];

        $searches = $this->unsetNonRequestedSearchQueries(searchQueries: $searchQueries, requestedFields: $requestedFields);
        $multiSearchQuery->addSearches(searches: $searches);

        try {
            $searchResult = $multiSearchQuery->search();
        } catch (HttpException) {
            $searchResult = null;
            $this->logger->error(message: 'Internal analytics multi search query timed out.', context: [
                'requested_fields' => $requestedFields,
                'project_id' => $projectId,
                'date_interval' => compact($start, $end),
            ]);
        }

        return $searchResult;
    }

    public function getAnonymousContributorsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): ResultSet {
        return $this->createAnonymousContributorsQuery(start: $start, end: $end, projectId: $projectId)->search();
    }

    public function getUserRegistrationsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): ResultSet {
        return $this->createUserRegistrationsQuery(start: $start, end: $end)->search();
    }

    public function getVotesResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): ResultSet {
        return $this->createVotesQuery(start: $start, end: $end, projectId: $projectId)->search();
    }

    public function getCommentsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): ResultSet {
        return $this->createCommentsQuery(start: $start, end: $end, projectId: $projectId)->search();
    }

    public function getContributionsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): ResultSet {
        return $this->createContributionsQuery(start: $start, end: $end, projectId: $projectId)->search();
    }

    public function getFollowersResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): ResultSet {
        return $this->createFollowersQuery(start: $start, end: $end, projectId: $projectId)->search();
    }

    public function getMostActiveContributorsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): ResultSet {
        return $this->createTopContributorsQuery(start: $start, end: $end, topContributorsCount: $projectId)->search();
    }

    public function getMostUsedProposalCategoriesResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): ResultSet {
        return $this->createMostUsedProposalCategoriesQuery(start: $start, end: $end, projectId: $projectId)->search();
    }

    public function getParticipantsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): ResultSet {
        return $this->createContributorsQuery(start: $start, end: $end, projectId: $projectId)->search();
    }

    public function createAnonymousContributorsQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): \Elastica\Search {
        // the object should either be debateAnonymousVote or an anonymous reply
        $objectTypeBoolQuery = new BoolQuery();
        $objectTypeBoolQuery->addShould(args: new Query\Term(term: ['objectType' => 'debateAnonymousVote']));
        $objectTypeBoolQuery->addShould(
            args: (new BoolQuery())
                ->addFilter(filter: new Query\Term(term: ['objectType' => 'reply']))
                ->addFilter(filter: new Query\Term(term: ['replyType' => 'replyAnonymous']))
        );

        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: $objectTypeBoolQuery)
            ->addFilter(
                filter: new Range(fieldName: 'createdAt', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Query\Term(term: ['published' => true]))
        ;
        $this->addProjectFilters(boolQuery: $boolQuery, projectId: $projectId);

        $query = new Query(query: $boolQuery);
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(
                agg: $this->addDateHistogram(name: 'anonymous_participations_per_interval', field: 'createdAt', start: $start, end: $end)
                    ->addAggregation(
                        aggregation: (new Cardinality(name: 'anonymous_participants_per_interval'))->setField(field: 'ipAddress')
                    )
            )
            ->addAggregation(agg: (new Cardinality(name: 'anonymous_participants'))->setField(field: 'ipAddress'))
        ;

        return $this->index->createSearch(query: $query);
    }

    public function addDateHistogram(string $name, string $field, \DateTimeInterface $start, \DateTimeInterface $end): DateHistogram
    {
        return (new DateHistogram(
            name: $name,
            field: $field,
            interval: $this->getDateHistogramInterval(start: $start, end: $end)
        ))
            ->setParam(key: 'min_doc_count', value: 0)
            ->setParam(key: 'extended_bounds', value: [
                'min' => $start->format(format: 'Y-m-d\TH:i'),
                'max' => $end->format(format: 'Y-m-d\TH:i'),
            ])
            ->setTimezone(timezone: $this->timezoneDetector->getTimezone())
        ;
    }

    private function getClient(): Client
    {
        return $this->index->getClient();
    }

    private function createUserRegistrationsQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Query\Terms(field: 'objectType', terms: ['user']))
            ->addFilter(
                filter: new Range(fieldName: 'createdAt', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Query\Term(term: ['enabled' => true]))
        ;

        $query = new Query(query: $boolQuery);
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(agg: $this->addDateHistogram(name: 'registrations', field: 'createdAt', start: $start, end: $end))
        ;

        return $this->index->createSearch(query: $query);
    }

    private function createVotesQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Query\Terms(field: 'objectType', terms: ['vote', 'debateAnonymousVote']))
            ->addFilter(
                filter: new Range(fieldName: 'createdAt', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Query\Term(term: ['published' => true]))
            ->addFilter(filter: new Query\Term(term: ['isAccounted' => true]))
        ;

        if ($projectId) {
            $boolQuery->addFilter(
                filter: new Query\Term(term: [
                    'project.id' => ['value' => $projectId],
                ])
            );
        }

        $query = new Query(query: $boolQuery);
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(agg: $this->addDateHistogram(name: 'votes', field: 'createdAt', start: $start, end: $end))
        ;

        return $this->index->createSearch(query: $query);
    }

    private function createCommentsQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Query\Terms(field: 'objectType', terms: ['comment']))
            ->addFilter(
                filter: new Range(fieldName: 'createdAt', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Query\Term(term: ['published' => true]))
        ;

        if ($projectId) {
            $boolQuery->addFilter(
                filter: (new BoolQuery())
                    ->addShould(
                        args: (new BoolQuery())
                            ->addMustNot(args: new Query\Exists(field: 'project'))
                            ->addFilter(filter: new Query\Term(term: ['event.projects.id' => $projectId]))
                    )
                    ->addShould(
                        args: (new BoolQuery())
                            ->addMustNot(args: new Query\Exists(field: 'project'))
                            ->addFilter(filter: new Query\Term(term: ['proposal.project.id' => $projectId]))
                    )
            );
        }

        $query = new Query(query: $boolQuery);
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(
                agg: $this->addDateHistogram(name: 'comments', field: 'createdAt', start: $start, end: $end)
            )
        ;

        return $this->index->createSearch(query: $query);
    }

    private function createContributionsQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): \Elastica\Search {
        // Does not include comments, since the comments are separately computed
        $objectTypes = [
            'reply',
            'proposal',
            'opinion',
            'opinionVersion',
            'argument',
            'debateArgument',
            'debateAnonymousArgument',
            'source',
        ];

        return $this->createAggregatedQuery(
            objectTypes: $objectTypes,
            aggregationName: 'contributions',
            start: $start,
            end: $end,
            projectId: $projectId
        );
    }

    private function createFollowersQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(filter: new Query\Term(term: ['objectType' => 'follower']))->addFilter(
            filter: new Range(fieldName: 'followedAt', args: [
                'gte' => $start->format(format: \DateTimeInterface::ATOM),
                'lt' => $end->format(format: \DateTimeInterface::ATOM),
            ])
        );

        if ($projectId) {
            $boolQuery->addFilter(
                filter: (new BoolQuery())
                    ->addShould(args: new Query\Term(term: ['opinion.project.id' => $projectId]))
                    ->addShould(args: new Query\Term(term: ['opinionVersion.project.id' => $projectId]))
                    ->addShould(args: new Query\Term(term: ['proposal.project.id' => $projectId]))
            );
        }

        $query = new Query(query: $boolQuery);
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(agg: $this->addDateHistogram(name: 'followers', field: 'followedAt', start: $start, end: $end))
        ;

        return $this->index->createSearch(query: $query);
    }

    private function createTopContributorsQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        int $topContributorsCount,
        ?string $projectId = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery->addFilter(filter: new Query\Term(term: ['published' => true]))->addFilter(
            filter: new Range(fieldName: 'createdAt', args: [
                'gte' => $start->format(format: \DateTimeInterface::ATOM),
                'lt' => $end->format(format: \DateTimeInterface::ATOM),
            ])
        );
        if ($projectId) {
            $boolQuery->addFilter(filter: new Query\Term(term: ['project.id' => $projectId]));
        }

        $this->addContributionsFilters(boolQuery: $boolQuery);
        $this->addProjectFilters(boolQuery: $boolQuery, projectId: $projectId);
        $query = new Query(query: $boolQuery);
        $query
            ->addAggregation(
                agg: (new Terms(name: 'author'))
                    ->setField(field: 'author.id')
                    ->setOrder(order: '_count', direction: 'desc')
                    ->setSize(size: $topContributorsCount)
                    ->addAggregation(
                        aggregation: (new Terms(name: 'objectType'))
                            ->setField(field: 'objectType')
                            ->setOrder(order: '_count', direction: 'desc')
                            ->setSize(size: 2)
                    )
            )
            ->setSize(size: 0)
        ;

        return $this->index->createSearch(query: $query);
    }

    private function createAggregatedQuery(
        array $objectTypes,
        string $aggregationName,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null,
        string $aggregatedField = 'createdAt'
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Query\Terms(field: 'objectType', terms: $objectTypes))
            ->addFilter(
                filter: new Range(fieldName: $aggregatedField, args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Query\Term(term: ['published' => true]))
        ;

        $this->addProjectFilters(boolQuery: $boolQuery, projectId: $projectId);

        $query = new Query(query: $boolQuery);
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(
                agg: $this->addDateHistogram(name: $aggregationName, field: $aggregatedField, start: $start, end: $end)
            )
        ;

        return $this->index->createSearch(query: $query);
    }

    private function createMostUsedProposalCategoriesQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Query\Term(term: ['objectType' => 'proposal']))
            ->addFilter(
                filter: new Range(fieldName: 'createdAt', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Query\Term(term: ['published' => true]))
        ;

        if ($projectId) {
            $boolQuery->addFilter(filter: new Query\Term(term: ['project.id' => $projectId]));
        }

        $query = new Query(query: $boolQuery);
        $query
            ->setSize(size: 0)
            ->setTrackTotalHits(trackTotalHits: true)
            ->addAggregation(
                agg: (new Terms(name: 'most_used_proposal_categories'))
                    ->setField(field: 'category.id')
                    ->setOrder(order: '_count', direction: 'desc')
                    ->setSize(size: 5)
            )
        ;

        return $this->index->createSearch(query: $query);
    }

    private function createContributorsQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectId = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(
                filter: new Range(fieldName: 'createdAt', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Query\Term(term: ['published' => true]))
        ;
        $this->addContributionsAndVotesFilters(boolQuery: $boolQuery);

        $this->addProjectFilters(boolQuery: $boolQuery, projectId: $projectId);

        $query = new Query(query: $boolQuery);
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(
                agg: $this->addDateHistogram(name: 'participations_per_interval', field: 'createdAt', start: $start, end: $end)
                    ->addAggregation(
                        aggregation: (new Cardinality(name: 'participants_per_interval'))->setField(field: 'author.id')
                    )
            )
            ->addAggregation(agg: (new Cardinality(name: 'participants'))->setField(field: 'author.id'))
        ;

        return $this->index->createSearch(query: $query);
    }

    private function addContributionsFilters(BoolQuery $boolQuery): BoolQuery
    {
        $boolQuery->addFilter(filter: new Query\Terms(field: 'objectType', terms: self::CONTRIBUTION_TYPES));

        return $boolQuery;
    }

    private function addContributionsAndVotesFilters(BoolQuery $boolQuery): BoolQuery
    {
        $boolQuery->addFilter(
            filter: new Query\Terms(
                field: 'objectType',
                terms: array_merge(self::CONTRIBUTION_TYPES, ['vote', 'debateAnonymousVote'])
            )
        );

        return $boolQuery;
    }

    private function addProjectFilters(BoolQuery $boolQuery, ?string $projectId = null): BoolQuery
    {
        if ($projectId) {
            $boolQuery->addFilter(
                filter: (new BoolQuery())
                    ->addShould(
                        args: (new BoolQuery())
                            ->addMustNot(args: new Query\Exists(field: 'project'))
                            ->addFilter(filter: new Query\Term(term: ['event.projects.id' => $projectId]))
                    )
                    ->addShould(
                        args: (new BoolQuery())
                            ->addMustNot(args: new Query\Exists(field: 'project'))
                            ->addFilter(filter: new Query\Term(term: ['proposal.project.id' => $projectId]))
                    )
                    ->addShould(
                        args: (new BoolQuery())
                            ->addFilter(filter: new Query\Exists(field: 'project'))
                            ->addFilter(filter: new Query\Term(term: ['project.id' => $projectId]))
                    )
            );
        }

        return $boolQuery;
    }

    /**
     * Redefine the pitch of the date histogram to years if the difference
     * between its start date and its end date is greater than 1 year.
     *
     * It avoid getting too much data on a low pitch.
     */
    private function getDateHistogramInterval(
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): string {
        $daysDiff = $start->diff(targetObject: $end)->days;
        $dateHistogramInterval = 'day';
        if ($daysDiff > 365) {
            $dateHistogramInterval = 'month';
        }

        return $dateHistogramInterval;
    }

    private function unsetNonRequestedSearchQueries(
        array $searchQueries,
        array $requestedFields
    ): array {
        // We unset the non-requested fields before starting the request.
        $requestedFieldsDiff = array_diff(array_keys(array: $searchQueries), $requestedFields);
        if (!empty($requestedFieldsDiff)) {
            foreach ($requestedFieldsDiff as $field) {
                unset($searchQueries[$field]);
            }
        }

        return $searchQueries;
    }
}
