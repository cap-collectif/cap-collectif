<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Enum\EventAffiliation;
use Capco\AppBundle\Enum\EventOrderField;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\EventRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\Exists;
use Elastica\Query\Term;
use Elastica\ResultSet;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class EventSearch extends Search
{
    final public const SEARCH_FIELDS = [
        'title',
        'title.std',
        'reference',
        'reference.std',
        'body',
        'body.std',
        'object',
        'object.std',
        'teaser',
        'teaser.std',
        'fullAddress',
        'fullAddress.std',
    ];

    public function __construct(
        Index $index,
        private readonly EventRepository $eventRepository,
        private readonly EntityManagerInterface $em
    ) {
        parent::__construct(index: $index);
        $this->type = 'event';
    }

    /**
     * @param array<string, mixed> $providedFilters
     * @param array<string, mixed> $orderBy
     */
    public function searchEvents(
        ?string $cursor,
        int $limit,
        ?string $terms,
        array $providedFilters,
        array $orderBy,
        ?array $affiliations = null,
        ?User $user = null,
        ?bool $onlyWhenAuthor = false,
        ?bool $showProjectAdmin = false
    ): ElasticsearchPaginatedResult {
        $boolQuery = new Query\BoolQuery();
        $boolQuery = $this->searchTermsInMultipleFields(
            query: $boolQuery,
            fields: self::SEARCH_FIELDS,
            terms: $terms,
            type: 'phrase_prefix'
        );

        $hasOwnerAffiliation
            = $user
            && !$onlyWhenAuthor
            && $affiliations
            && \in_array(needle: EventAffiliation::OWNER, haystack: $affiliations, strict: true);
        if ($hasOwnerAffiliation) {
            $boolQuery->addFilter(filter: new Term(term: ['owner.id' => $user->getId()]));
        }

        if ($user && $onlyWhenAuthor) {
            $boolQuery->addFilter(filter: new Term(term: ['author.id' => $user->getId()]));
        }

        if (isset($providedFilters['isFuture'])) {
            switch ($providedFilters['isFuture']) {
                // PASSED only
                case false:
                    $dateBoolQuery = new Query\BoolQuery();
                    $endDateIsNullQuery = new Query\BoolQuery();
                    $dateBoolQuery->addShould(args: new Query\Range(fieldName: 'endAt', args: ['lt' => 'now/d']));
                    $endDateIsNullQuery->addMustNot(args: new Exists(field: 'endAt'));
                    $dateBoolQuery->addShould(args: $endDateIsNullQuery);
                    $boolQuery->addFilter(filter: $dateBoolQuery);
                    $boolQuery->addMust(args: new Query\Range(fieldName: 'startAt', args: ['lt' => 'now/d']));

                    break;

                    // FUTURE and current
                case true:
                    $dateBoolQuery = new Query\BoolQuery();
                    $dateBoolQuery->addShould(args: new Query\Range(fieldName: 'startAt', args: ['gte' => 'now/d']));
                    $dateBoolQuery->addShould(args: new Query\Range(fieldName: 'endAt', args: ['gte' => 'now/d']));
                    $boolQuery->addFilter(filter: $dateBoolQuery);

                    break;

                    // FUTURE and PASSED (null case)
                default:
                    break;
            }
        }

        if (!$showProjectAdmin) {
            $boolQuery->addFilter(filter: new Term(term: ['author.isOnlyProjectAdmin' => ['value' => false]]));
        }

        $filters = $this->getFilters(providedFilters: $providedFilters);
        foreach ($filters as $key => $value) {
            $boolQuery->addFilter(filter: new Term(term: [$key => ['value' => $value]]));
        }
        $boolQuery->addFilter(filter: new Exists(field: 'id'));

        if ('random' === $orderBy['field']) {
            $query = $this->getRandomSortedQuery(query: $boolQuery);
        } else {
            $query = new Query(query: $boolQuery);
            $query->setSort(sortArgs: $this->getEventSort(orderBy: $orderBy));
        }

        $query->setSource(params: ['id'])->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setTrackTotalHits(trackTotalHits: true);

        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return $this->getData(cursors: $cursors, response: $resultSet);
    }

    public function getData(array $cursors, ResultSet $response): ElasticsearchPaginatedResult
    {
        $emFilters = $this->em->getFilters();
        if ($emFilters->isEnabled(name: 'softdeleted')) {
            $this->em->getFilters()->disable(name: 'softdeleted');
        }
        $results = new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->eventRepository, resultSet: $response),
            cursors: $cursors,
            totalCount: $response->getTotalHits()
        );
        $emFilters->enable(name: 'softdeleted');

        return $results;
    }

    public function getAllIdsOfAuthorOfEvent(?string $terms = null): array
    {
        $boolQuery = new Query\BoolQuery();
        $boolQuery = $this->searchTermsInMultipleFields(
            query: $boolQuery,
            fields: ['author.username', 'author.username.std'],
            terms: $terms,
            type: 'phrase_prefix'
        );

        $query = new Query(query: $boolQuery);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);

        $authorIds = [];

        foreach ($resultSet->getResults() as $key => $result) {
            $authorIds[$key] = $result->getData()['author']['id'];
        }

        return array_unique(array: $authorIds);
    }

    /**
     * @param array<string, mixed> $orderBy
     *
     * @return array<string, array<string, mixed>>
     */
    private function getEventSort(array $orderBy): array
    {
        return match ($orderBy['field']) {
            EventOrderField::END_AT => [
                'endAt' => ['order' => $orderBy['direction']],
                'startAt' => ['order' => $orderBy['direction']],
                'createdAt' => ['order' => $orderBy['direction']],
            ],
            EventOrderField::START_AT => [
                'startAt' => ['order' => $orderBy['direction']],
                'endAt' => ['order' => $orderBy['direction']],
                'createdAt' => ['order' => $orderBy['direction']],
            ],
            default => throw new \RuntimeException(message: "Unknown order: {$orderBy['field']}"),
        };
    }

    /**
     * @param array<string, mixed> $providedFilters
     *
     * @return array<string, mixed>
     */
    private function getFilters(array $providedFilters): array
    {
        $filters = [];

        if (isset($providedFilters['themes'])) {
            $filters['themes.id'] = $providedFilters['themes'];
        }
        if (isset($providedFilters['districts'])) {
            $filters['districts.id'] = GlobalId::fromGlobalId(globalId: $providedFilters['districts'])['id'];
        }
        if (isset($providedFilters['locale'])) {
            $filters['translations.locale'] = $providedFilters['locale'];
        }
        if (isset($providedFilters['isRegistrable'])) {
            $filters['isRegistrable'] = $providedFilters['isRegistrable'];
        }
        if (isset($providedFilters['enabled'])) {
            $filters['enabled'] = $providedFilters['enabled'];
        }
        if (isset($providedFilters['projects'])) {
            $filters['projects.id'] = $providedFilters['projects'];
        }
        if (isset($providedFilters['userType'])) {
            $filters['author.userType.id'] = $providedFilters['userType'];
        }
        if (isset($providedFilters['author'])) {
            $filters['author.id'] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $providedFilters['author'])[
                'id'
            ];
        }
        if (isset($providedFilters['status']) && null !== $providedFilters['status']) {
            $filters['eventStatus'] = $providedFilters['status'];
        }

        return $filters;
    }
}
