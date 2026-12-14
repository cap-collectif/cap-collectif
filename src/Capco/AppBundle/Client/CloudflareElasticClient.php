<?php

namespace Capco\AppBundle\Client;

use Capco\AdminBundle\Timezone\GlobalConfigurationTimeZoneDetector;
use Capco\AppBundle\Elasticsearch\Client;
use Capco\AppBundle\Enum\PlatformAnalyticsTrafficSourceType;
use Elastica\Aggregation\Cardinality;
use Elastica\Aggregation\DateHistogram;
use Elastica\Aggregation\Terms;
use Elastica\Connection;
use Elastica\Exception\ClientException;
use Elastica\Exception\Connection\HttpException;
use Elastica\Multi\ResultSet;
use Elastica\Multi\Search;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Range;
use Elastica\Query\Term;
use Psr\Log\LoggerInterface;

class CloudflareElasticClient
{
    private readonly Client $esClient;
    private readonly LoggerInterface $esLoggerCollector;
    private string $index;

    public function __construct(
        private readonly LoggerInterface $logger,
        LoggerInterface $esLoggerCollector,
        private string $hostname,
        string $environment,
        string $elasticsearchHost,
        string $logpushElasticsearchHost,
        string $logpushElasticsearchIndex,
        string $logpushElasticsearchUsername,
        string $logpushElasticsearchPassword,
        string $logpushElasticsearchPort,
        private readonly GlobalConfigurationTimeZoneDetector $timezoneDetector
    ) {
        $this->hostname = strtolower(string: $hostname);
        $this->esClient = $this->createEsClient(
            environment: $environment,
            elasticsearchHost: $elasticsearchHost,
            logger: $esLoggerCollector,
            logpushElasticsearchHost: $logpushElasticsearchHost,
            logpushElasticsearchIndex: $logpushElasticsearchIndex,
            logpushElasticsearchUsername: $logpushElasticsearchUsername,
            logpushElasticsearchPassword: $logpushElasticsearchPassword,
            logpushElasticsearchPort: $logpushElasticsearchPort
        );
    }

    public function getTrafficSourcesAnalyticsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug = null
    ): ?ResultSet {
        $multisearchQuery = new Search(client: $this->esClient);
        $multisearchQuery->addSearches(searches: [
            PlatformAnalyticsTrafficSourceType::SEARCH_ENGINE => $this->createSearchEngineEntriesQuery(
                start: $start,
                end: $end,
                projectSlug: $projectSlug
            ),
            PlatformAnalyticsTrafficSourceType::SOCIAL_NETWORK => $this->createSocialNetworksEntriesQuery(
                start: $start,
                end: $end,
                projectSlug: $projectSlug
            ),
            PlatformAnalyticsTrafficSourceType::DIRECT => $this->createDirectEntriesQuery(
                start: $start,
                end: $end,
                projectSlug: $projectSlug
            ),
            PlatformAnalyticsTrafficSourceType::EXTERNAL_LINK => $this->createExternalEntriesQuery(
                start: $start,
                end: $end,
                projectSlug: $projectSlug
            ),
        ]);

        try {
            $searchResult = $multisearchQuery->search();
        } catch (ClientException) {
            $this->esClient->addConnection(connection: new Connection(params: $this->esClient->getConfig()));
            $searchResult = $multisearchQuery->search();
        } catch (HttpException) {
            $searchResult = null;
            $this->logger->error(message: 'Traffic source multi search query timed out.', context: [
                'project_slug' => $projectSlug,
                'date_interval' => compact($start, $end),
            ]);
        }

        return $searchResult;
    }

    public function getExternalAnalyticsSearches(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug,
        array $requestedFields
    ): array {
        $searchQueries = [];

        if (\in_array(needle: 'visitors', haystack: $requestedFields, strict: true)) {
            $searchQueries['visitors'] = $this->createUniqueVisitorsQuery(
                start: $start,
                end: $end,
                projectSlug: $projectSlug
            );
        }
        if (\in_array(needle: 'pageViews', haystack: $requestedFields, strict: true)) {
            $searchQueries['pageViews'] = $this->createPageViewsQuery(start: $start, end: $end, projectSlug: $projectSlug);
        }
        if (\in_array(needle: 'mostVisitedPages', haystack: $requestedFields, strict: true)) {
            $searchQueries['mostVisitedPages'] = $this->createMostVisitedPagesQuery(
                start: $start,
                end: $end,
                projectSlug: $projectSlug
            );
        }

        return $searchQueries;
    }

    public function getExternalAnalyticsResultSet(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug,
        array $requestedFields
    ): ?ResultSet {
        $multisearchQuery = new Search(client: $this->esClient);

        $searchQueries = $this->getExternalAnalyticsSearches(
            start: $start,
            end: $end,
            projectSlug: $projectSlug,
            requestedFields: $requestedFields
        );
        $multisearchQuery->addSearches(searches: $searchQueries);

        try {
            $searchResult = $multisearchQuery->search();
        } catch (HttpException) {
            $searchResult = null;
            $this->logger->error(message: 'External analytic multi search query timed out.', context: [
                'project_slug' => $projectSlug,
                'date_interval' => compact($start, $end),
            ]);
        }

        return $searchResult;
    }

    /**
     * Checks if ALL documents for date range (and projectSlug) have "clientIP" field,
     * so that we can use it later.
     */
    public function canUseClientIpField(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug
    ): bool {
        $useragentFieldSearchQuery = new Search(client: $this->esClient);

        // Actually counting how many documents don't have "clientIP" field.
        $boolQuery = new BoolQuery();

        $boolQuery
            ->addFilter(filter: new Term(term: ['clientRequestHost.keyword' => $this->hostname]))
            ->addFilter(
                filter: new Range(fieldName: 'edgeEndTimestamp', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addMustNot(
                args: new Query\Exists(field: 'clientIP')
            )
        ;

        $query = new Query(query: $this->filterClientRequestURIByProject(boolQuery: $boolQuery, projectSlug: $projectSlug));
        $query->setSize(size: 1);

        $useragentFieldSearchQuery->addSearch(search: $this->createSearchQuery(query: $query));

        $searchResult = $useragentFieldSearchQuery->search()->getResponse()->getData();

        // If zero results, it means that ALL documents have the field.
        return isset($searchResult['responses'][0]['hits']['total']['value'])
            && 0 === $searchResult['responses'][0]['hits']['total']['value'];
    }

    /**
     * @param string[] $sources
     *
     * @return array<string, mixed>
     */
    public function getGeoIpByIpAddress(string $ipAddress, array $sources): ?array
    {
        $boolQuery = (new BoolQuery())
            ->addFilter(filter: new Term(term: ['clientIP' => $ipAddress]))
        ;

        $query = (new Query(query: $boolQuery))
            ->setSource(params: $sources)
            ->setSize(size: 1)
        ;

        $response = $this->esClient->getIndex(name: $this->index)->search(query: $query);

        if ([] === $response->getResults()) {
            return null;
        }

        return $response->current()->getData()['geoip'];
    }

    private function createUniqueVisitorsQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Term(term: ['clientRequestHost.keyword' => $this->hostname]))
            ->addMustNot(
                args: (new BoolQuery())->addFilter(
                    filter: new Query\Terms(field: 'clientIPClass.keyword', terms: ['searchEngine', 'monitoringService', 'badHost', 'scan'])
                )
            )
            ->addFilter(
                filter: new Range(fieldName: 'edgeEndTimestamp', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
        ;

        $dateHistogram = (new DateHistogram(
            name: 'visitors_per_interval',
            field: 'edgeEndTimestamp',
            interval: $this->getDateHistogramInterval(start: $start, end: $end)
        ))
            ->setParam(key: 'min_doc_count', value: 0)
            ->setParam(key: 'extended_bounds', value: [
                'min' => $start->format(format: 'Y-m-d\TH:i'),
                'max' => $end->format(format: 'Y-m-d\TH:i'),
            ])
            ->setTimezone(timezone: $this->timezoneDetector->getTimezone())
            ->addAggregation(
                aggregation: (new Cardinality(name: 'unique_visitors_per_interval'))->setField(field: 'clientIP.keyword')
            )
        ;

        if ($this->canUseClientIpField(start: $start, end: $end, projectSlug: $projectSlug)) {
            $dateHistogram
                ->addAggregation(
                    aggregation: (new Cardinality(name: 'unique_visitors_per_interval'))->setField(field: 'clientIP.keyword')
                )
            ;
        } else {
            $dateHistogram
                ->addAggregation(
                    aggregation: (new Cardinality(name: 'unique_visitors_per_interval'))->setField(field: 'uniqueVisitorFingerprint.keyword')
                )
            ;
        }

        $query = new Query(query: $this->filterClientRequestURIByProject(boolQuery: $boolQuery, projectSlug: $projectSlug));
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(agg: $dateHistogram)
        ;

        return $this->createSearchQuery(query: $query);
    }

    private function createPageViewsQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(filter: new Term(term: ['clientRequestHost.keyword' => $this->hostname]))
            ->addMustNot(
                args: (new BoolQuery())->addFilter(
                    filter: new Query\Terms(field: 'clientIPClass.keyword', terms: ['searchEngine', 'monitoringService', 'badHost', 'scan'])
                )
            )
            ->addFilter(
                filter: new Range(fieldName: 'edgeEndTimestamp', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
        ;

        $query = new Query(query: $this->filterClientRequestURIByProject(boolQuery: $boolQuery, projectSlug: $projectSlug));
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(
                agg: (new DateHistogram(
                    name: 'page_view_per_interval',
                    field: 'edgeEndTimestamp',
                    interval: $this->getDateHistogramInterval(start: $start, end: $end)
                ))
                    ->setParam(key: 'min_doc_count', value: 0)
                    ->setParam(key: 'extended_bounds', value: [
                        'min' => $start->format(format: 'Y-m-d\TH:i'),
                        'max' => $end->format(format: 'Y-m-d\TH:i'),
                    ])
                    ->setTimezone(timezone: $this->timezoneDetector->getTimezone())
            )
        ;

        return $this->createSearchQuery(query: $query);
    }

    private function createMostVisitedPagesQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(
                filter: new Range(fieldName: 'edgeEndTimestamp', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Term(term: ['clientRequestHost.keyword' => $this->hostname]))
        ;

        $query = new Query(query: $this->filterClientRequestURIByProject(boolQuery: $boolQuery, projectSlug: $projectSlug));
        $query
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSize(size: 0)
            ->addAggregation(
                agg: (new Terms(name: 'most_seen_pages'))
                    ->setField(field: 'clientRequestURI.keyword')
                    ->setOrder(order: '_count', direction: 'desc')
                    ->setSize(size: 10)
            )
        ;

        return $this->createSearchQuery(query: $query);
    }

    private function createSearchEngineEntriesQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(
                filter: (new BoolQuery())
                    ->addShould(
                        args: (new BoolQuery())->addFilter(
                            filter: new Term(term: ['clientIPClass' => 'searchEngine'])
                        )
                    )
                    ->addShould(
                        args: (new BoolQuery())->addFilter(
                            filter: new Term(term: ['searchEngineReferer' => true])
                        )
                    )
            )
            ->addFilter(
                filter: new Range(fieldName: 'edgeEndTimestamp', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Term(term: ['clientRequestHost.keyword' => $this->hostname]))
        ;

        $query = new Query(query: $this->filterClientRequestURIByProject(boolQuery: $boolQuery, projectSlug: $projectSlug));
        $query
            ->addAggregation(
                agg: (new Cardinality(name: 'search_engine_entries'))->setField(field: 'clientIP.keyword')
            )
            ->setSize(size: 0)
            ->setTrackTotalHits(trackTotalHits: true)
        ;

        return $this->createSearchQuery(query: $query);
    }

    private function createSocialNetworksEntriesQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(
                filter: new Range(fieldName: 'edgeEndTimestamp', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Term(term: ['socialNetworkReferer' => true]))
            ->addFilter(filter: new Term(term: ['clientRequestHost.keyword' => $this->hostname]))
        ;

        $query = new Query(query: $this->filterClientRequestURIByProject(boolQuery: $boolQuery, projectSlug: $projectSlug));
        $query->setSize(size: 0)->setTrackTotalHits(trackTotalHits: true);

        return $this->createSearchQuery(query: $query);
    }

    private function createDirectEntriesQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(
                filter: new Range(fieldName: 'edgeEndTimestamp', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Term(term: ['clientRequestHost.keyword' => $this->hostname]))
            ->addMustNot(args: new Query\Exists(field: 'clientRequestReferer'))
            ->addMustNot(args: new Query\Exists(field: 'socialNetworkReferer'))
        ;

        $query = new Query(query: $this->filterClientRequestURIByProject(boolQuery: $boolQuery, projectSlug: $projectSlug));
        $query->setSize(size: 0)->setTrackTotalHits(trackTotalHits: true);

        return $this->createSearchQuery(query: $query);
    }

    private function createExternalEntriesQuery(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $projectSlug = null
    ): \Elastica\Search {
        $boolQuery = new BoolQuery();
        $boolQuery
            ->addFilter(
                filter: new Range(fieldName: 'edgeEndTimestamp', args: [
                    'gte' => $start->format(format: \DateTimeInterface::ATOM),
                    'lt' => $end->format(format: \DateTimeInterface::ATOM),
                ])
            )
            ->addFilter(filter: new Query\Exists(field: 'clientRequestReferer'))
            ->addMustNot(args: new Term(term: ['socialNetworkReferer' => true]))
            ->addMustNot(args: new Term(term: ['searchEngineReferer' => true]))
            ->addFilter(filter: new Term(term: ['clientRequestHost.keyword' => $this->hostname]))
        ;

        $query = new Query(query: $this->filterClientRequestURIByProject(boolQuery: $boolQuery, projectSlug: $projectSlug));
        $query->setSize(size: 0)->setTrackTotalHits(trackTotalHits: true);

        return $this->createSearchQuery(query: $query);
    }

    private function filterClientRequestURIByProject(
        BoolQuery $boolQuery,
        ?string $projectSlug = null
    ): BoolQuery {
        if ($projectSlug) {
            $boolQuery->addFilter(filter: new Term(term: ['projectSlug.keyword' => $projectSlug]));
        }

        return $boolQuery;
    }

    private function createEsClient(
        string $environment,
        string $elasticsearchHost,
        LoggerInterface $logger,
        string $logpushElasticsearchHost,
        string $logpushElasticsearchIndex,
        string $logpushElasticsearchUsername,
        string $logpushElasticsearchPassword,
        string $logpushElasticsearchPort
    ): Client {
        $devOrTest = \in_array(needle: $environment, haystack: ['dev', 'test'], strict: true);
        $this->index = $devOrTest ? 'analytics_test' : $logpushElasticsearchIndex;

        return new Client(
            config: [
                'host' => $devOrTest ? $elasticsearchHost : $logpushElasticsearchHost,
                'port' => $devOrTest ? '9200' : $logpushElasticsearchPort,
                'username' => $devOrTest ? '' : $logpushElasticsearchUsername,
                'password' => $devOrTest ? '' : $logpushElasticsearchPassword,
                'transport' => $devOrTest ? 'http' : 'https',
                'log' => true,
                'persistent' => false,
            ],
            callback: null,
            logger: $logger,
            debug: $devOrTest
        );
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

    private function createSearchQuery(Query $query): \Elastica\Search
    {
        return $this->esClient->getIndex(name: $this->index)->createSearch(query: $query);
    }
}
