<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Query;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\Client\CloudflareElasticClient;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\DTO\Analytics\AnalyticsAnonymousContributors;
use Capco\AppBundle\DTO\Analytics\AnalyticsComments;
use Capco\AppBundle\DTO\Analytics\AnalyticsContributions;
use Capco\AppBundle\DTO\Analytics\AnalyticsContributors;
use Capco\AppBundle\DTO\Analytics\AnalyticsFollowers;
use Capco\AppBundle\DTO\Analytics\AnalyticsMostVisitedPages;
use Capco\AppBundle\DTO\Analytics\AnalyticsPageViews;
use Capco\AppBundle\DTO\Analytics\AnalyticsRegistrations;
use Capco\AppBundle\DTO\Analytics\AnalyticsTrafficSources;
use Capco\AppBundle\DTO\Analytics\AnalyticsVisitors;
use Capco\AppBundle\DTO\Analytics\AnalyticsVotes;
use Capco\AppBundle\Elasticsearch\AnalyticsMostUsedProposalCategories;
use Capco\AppBundle\Elasticsearch\AnalyticsTopContributors;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Search\AnalyticsSearch;
use Elastica\ResultSet;
use GraphQL\Error\UserError;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class QueryAnalyticsDataLoader extends BatchDataLoader
{
    public function __construct(
        private readonly AnalyticsSearch $analyticsSearch,
        private readonly ProjectRepository $projectRepository,
        private readonly CloudflareElasticClient $cloudflareElasticClient,
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache,
        private readonly AnalyticsTopContributors $analyticsTopContributors,
        private readonly AnalyticsMostUsedProposalCategories $analyticsMostUsedProposalCategories
    ) {
        parent::__construct(
            batchFunction: $this->all(...),
            promiseFactory: $promiseFactory,
            logger: $logger,
            cache: $cache,
            cachePrefix: $cachePrefix,
            cacheTtl: $cacheTtl,
            debug: $debug,
            collector: $collector,
            stopwatch: $stopwatch,
            enableCache: $enableCache
        );
    }

    public function invalidate(): void
    {
        $this->invalidateAll();
    }

    public function all(array $keys): Promise
    {
        $filters = $keys[0];
        [$start, $end, $projectId, $requestedFields, $topContributorsCount] = [
            new \DateTime(datetime: $filters['startAt']),
            new \DateTime(datetime: $filters['endAt']),
            GlobalId::fromGlobalId(globalId: $filters['projectId'])['id'],
            $filters['requestedFields'],
            $filters['topContributorsCount'],
        ];

        $projectSlug = null;
        if ($projectId) {
            /** @var Project $project */
            $project = $this->projectRepository->find(id: $projectId);
            if (!$project) {
                throw new UserError(message: 'This project id does not exist.');
            }
            $projectSlug = $project->getSlug();
        }

        $minDate = new \DateTime(datetime: '2014-01-01');
        if ($start < $minDate) {
            $start = $minDate;
        }

        // Prefill the results array with empty
        // arrays to prevent useless processing.
        $results = array_fill_keys(keys: $requestedFields, value: null);

        $internalAnalyticKeys = [
            'registrations',
            'votes',
            'comments',
            'contributions',
            'followers',
            'contributors',
            'topContributors',
            'anonymousContributors',
            'mostUsedProposalCategories',
        ];
        $externalAnalyticKeys = ['visitors', 'pageViews', 'mostVisitedPages'];

        // Before triggering each multi search query, we check if we need to by
        // the intersection of the requested fields and those available in the queries
        if (!empty(array_intersect($requestedFields, $internalAnalyticKeys))) {
            $internalSets = $this->analyticsSearch->getInternalAnalyticsResultSet(
                start: $start,
                end: $end,
                topContributorsCount: $topContributorsCount,
                requestedFields: $requestedFields,
                projectId: $projectId
            );
            $sets = $internalSets->getResultSets();

            if (isset($sets['registrations'])) {
                $results['registrations'] = AnalyticsRegistrations::fromEs(set: $sets['registrations']);
            }
            if (isset($sets['votes'])) {
                $results['votes'] = AnalyticsVotes::fromEs(set: $sets['votes']);
            }
            if (isset($sets['comments'])) {
                $results['comments'] = AnalyticsComments::fromEs(set: $sets['comments']);
            }
            if (isset($sets['contributions'])) {
                $results['contributions'] = AnalyticsContributions::fromEs(set: $sets['contributions']);
            }
            if (isset($sets['followers'])) {
                $results['followers'] = AnalyticsFollowers::fromEs(set: $sets['followers']);
            }
            if (isset($sets['contributors'])) {
                $results['contributors'] = AnalyticsContributors::fromEs(set: $sets['contributors']);
            }
            if (isset($sets['topContributors'])) {
                $results['topContributors'] = $this->analyticsTopContributors
                    ->fromEs(set: $sets['topContributors'])
                    ->getContributors()
                ;
            }
            if (isset($sets['anonymousContributors'])) {
                $results['anonymousContributors'] = AnalyticsAnonymousContributors::fromEs(
                    set: $sets['anonymousContributors']
                );
            }
            if (isset($sets['mostUsedProposalCategories'])) {
                $results[
                    'mostUsedProposalCategories'
                ] = $this->analyticsMostUsedProposalCategories->fromEs(
                    set: $sets['mostUsedProposalCategories']
                );
            }
        }

        if (
            !empty(array_intersect($requestedFields, $externalAnalyticKeys))
            && ($externalSets = $this->cloudflareElasticClient->getExternalAnalyticsResultSet(
                start: $start,
                end: $end,
                projectSlug: $projectSlug,
                requestedFields: $requestedFields
            ))
        ) {
            $sets = $externalSets->getResultSets();
            if (isset($sets['visitors']) && !$this->hasResultSetError(set: $sets['visitors'], field: 'visitors')) {
                $results['visitors'] = AnalyticsVisitors::fromEs(set: $sets['visitors']);
            }
            if (isset($sets['pageViews']) && !$this->hasResultSetError(set: $sets['pageViews'], field: 'pageViews')) {
                $results['pageViews'] = AnalyticsPageViews::fromEs(set: $sets['pageViews']);
            }
            if (
                isset($sets['mostVisitedPages'])
                && !$this->hasResultSetError(set: $sets['mostVisitedPages'], field: 'mostVisitedPages')
            ) {
                $results['mostVisitedPages'] = AnalyticsMostVisitedPages::fromEs(
                    set: $sets['mostVisitedPages']
                );
            }
        }

        if (
            \in_array(needle: 'trafficSources', haystack: $requestedFields, strict: true)
            && ($trafficSources = $this->cloudflareElasticClient->getTrafficSourcesAnalyticsResultSet(
                start: $start,
                end: $end,
                projectSlug: $projectSlug
            ))
            && !$this->hasMultiResultSetError(set: $trafficSources, field: 'trafficSources')
        ) {
            $results['trafficSources'] = AnalyticsTrafficSources::fromEs(multiSet: $trafficSources);
        }

        return $this->getPromiseAdapter()->createAll([$results]);
    }

    protected function serializeKey($key): array
    {
        return [
            'startAt' => (new \DateTime(datetime: $key['startAt']))->format(format: \DateTimeInterface::ATOM),
            'endAt' => (new \DateTime(datetime: $key['endAt']))->format(format: \DateTimeInterface::ATOM),
            'projectId' => $key['projectId'],
            'requestedFields' => $key['requestedFields'],
            'topContributorsCount' => $key['topContributorsCount'],
        ];
    }

    private function hasResultSetError(ResultSet $set, string $field): bool
    {
        if (!$set->getResponse()->hasError()) {
            return false;
        }

        $this->logger->warning(message: 'External analytics result set failed.', context: [
            'field' => $field,
            'response' => $set->getResponse()->getData(),
        ]);

        return true;
    }

    private function hasMultiResultSetError(\Elastica\Multi\ResultSet $set, string $field): bool
    {
        if (!$set->hasError()) {
            return false;
        }

        foreach ($set->getResultSets() as $name => $resultSet) {
            $this->hasResultSetError(set: $resultSet, field: sprintf('%s.%s', $field, $name));
        }

        return true;
    }
}
