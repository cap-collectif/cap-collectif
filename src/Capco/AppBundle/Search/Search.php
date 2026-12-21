<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Utils\RequestGuesser;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Exists;
use Elastica\Query\Term;
use Elastica\ResultSet;
use Symfony\Component\HttpFoundation\RequestStack;

abstract class Search
{
    public const NONE_VALUE = 'NONE';
    public const RESULTS_PER_PAGE = 10;
    public const BIG_INT_VALUE = 2147483647;

    public const AVAILABLE_TYPES_FOR_MULTI_MATCH = [
        Query\MultiMatch::TYPE_BEST_FIELDS,
        Query\MultiMatch::TYPE_MOST_FIELDS,
        Query\MultiMatch::TYPE_CROSS_FIELDS,
        Query\MultiMatch::TYPE_PHRASE,
        Query\MultiMatch::TYPE_PHRASE_PREFIX,
    ];
    protected $type;

    public function __construct(
        protected Index $index
    ) {}

    public static function generateSeed(?RequestStack $requestStack = null, $viewer = null)
    {
        if ($viewer instanceof User) {
            // sprintf with %u is here in order to avoid negative int.
            return sprintf('%u', crc32(string: (string) $viewer->getId()));
        }

        if ($requestStack && $requestStack->getCurrentRequest()) {
            // sprintf with %u is here in order to avoid negative int.
            return sprintf(
                '%u',
                ip2long(ip: RequestGuesser::getClientIpFromRequest(request: $requestStack->getCurrentRequest()))
            );
        }

        return random_int(min: 0, max: \PHP_INT_MAX);
    }

    public function getHydratedResults(EntityRepository $repository, array $ids): array
    {
        // We can't use findById because we would lost the correct order given by ES
        // https://stackoverflow.com/questions/28563738/symfony-2-doctrine-find-by-ordered-array-of-id/28578750
        $results = $repository->hydrateFromIds($ids);
        // We have to restore the correct order of ids, because Doctrine has lost it, see:
        // https://stackoverflow.com/questions/28563738/symfony-2-doctrine-find-by-ordered-array-of-id/28578750
        usort(
            array: $results,
            callback: static fn ($a, $b) => array_search(needle: $a->getId(), haystack: $ids, strict: false) <=> array_search(needle: $b->getId(), haystack: $ids, strict: false)
        );

        return $results;
    }

    public function getHydratedResultsFromRepositories(array $repositories, ResultSet $set): array
    {
        $informations = [];

        foreach ($set->getResults() as $key => $result) {
            $informations[$key] = [
                'id' => $result->getDocument()->get(key: 'id'),
                'objectType' => $result->getDocument()->get(key: 'objectType'),
                'geoip' => $result->getDocument()->has(key: 'geoip')
                    ? $result->getDocument()->get(key: 'geoip')
                    : null,
            ];
        }
        $ids = [];

        foreach ($informations as $key => $information2) {
            $ids[$key] = $information2['id'];
        }

        $mappedInformations = [];

        foreach ($informations as $key => $information2) {
            $mappedInformations[$key] = $information2['objectType'];
        }

        $types = array_unique(
            array: $mappedInformations
        );
        $map = [];
        foreach ($types as $type) {
            $typeInformations = array_filter(
                array: $informations,
                callback: static fn (array $information) => $information['objectType'] === $type
            );
            $typeIds = [];

            foreach ($typeInformations as $key => $information2) {
                $typeIds[$key] = $information2['id'];
            }
            $map[$type] = $typeIds;
        }
        // We can't use findById because we would lost the correct order given by ES
        // https://stackoverflow.com/questions/28563738/symfony-2-doctrine-find-by-ordered-array-of-id/28578750
        $results = [];
        foreach ($map as $objectType => $objectIds) {
            array_push($results, ...$repositories[$objectType]->hydrateFromIds($objectIds));
        }
        // We have to restore the correct order of ids, because Doctrine has lost it, see:
        // https://stackoverflow.com/questions/28563738/symfony-2-doctrine-find-by-ordered-array-of-id/28578750
        usort(array: $results, callback: static fn ($a, $b) => array_search(needle: $a->getId(), haystack: $ids, strict: false) <=> array_search(needle: $b->getId(), haystack: $ids, strict: false));

        $this->addGeoIpData(results: $results, informations: $informations);

        return $results;
    }

    protected function addGeoIpData(array $results, array $informations): void
    {
        $informationsWithIdAsKey = [];
        foreach ($informations as $information) {
            $informationsWithIdAsKey[$information['id']] = $information['geoip'];
        }
        foreach ($results as $result) {
            if (!empty($informationsWithIdAsKey[$result->getId()])) {
                $result->geoip = [
                    'countryName' => $informationsWithIdAsKey[$result->getId()]['country_name'] ?? null,
                    'regionName' => $informationsWithIdAsKey[$result->getId()]['region_name'] ?? null,
                    'cityName' => $informationsWithIdAsKey[$result->getId()]['city_name'] ?? null,
                ];
            }
        }
    }

    /**
     * Type does not exists anymore in Elasticsearch,
     * so we use this method to add a "objectType" filter.
     *
     * @param null|mixed $type
     */
    protected function addObjectTypeFilter(Query $query, $type = null): void
    {
        $bool = $query->getQuery();

        if (!$bool instanceof BoolQuery) {
            $bool = new BoolQuery();
            $bool->addMust(args: $query->getQuery());
        }

        $bool->addFilter(filter: $this->createObjectTypeFilter(type: $type));
        $query->setQuery(query: $bool);
    }

    protected function addObjectNotTypeFilter(Query $query, $type = null): void
    {
        $bool = $query->getQuery();

        if (!$bool instanceof BoolQuery) {
            $bool = new BoolQuery();
            $bool->addMust(args: $query->getQuery());
        }

        $bool->addMustNot(args: $this->createObjectTypeFilter(type: $type));

        $query->setQuery(query: $bool);
    }

    protected function searchTermsInMultipleFields(
        BoolQuery $query,
        array $fields,
        $terms = null,
        $type = null
    ): BoolQuery {
        if (empty(trim(string: (string) $terms))) {
            $multiMatchQuery = new Query\MatchAll();
        } else {
            $fields = $this->formatFieldsBoosts(fields: $fields);
            $multiMatchQuery = new Query\MultiMatch();
            $multiMatchQuery->setQuery(query: $terms)->setFields(fields: $fields);

            if ($type && \in_array(needle: $type, haystack: self::AVAILABLE_TYPES_FOR_MULTI_MATCH, strict: true)) {
                $multiMatchQuery->setType(type: $type);
            }
        }
        $query->addMust(args: $multiMatchQuery);

        return $query;
    }

    /** @param array<bool|float|int|string>|string $terms */
    protected function searchNotInTermsForField(
        BoolQuery $query,
        $fieldName,
        $terms
    ): BoolQuery {
        if (\is_array(value: $terms)) {
            $matchQuery = new Query\Terms(field: $fieldName, terms: array_values(array: $terms));
        } else {
            $matchQuery = new Query\MatchQuery(field: $fieldName, values: $terms);
        }

        $query->addMustNot(args: $matchQuery);

        return $query;
    }

    protected function getHydratedResultsFromResultSet(
        EntityRepository $repository,
        ResultSet $resultSet
    ): array {
        $ids = [];

        foreach ($resultSet->getResults() as $key => $result) {
            $ids[$key] = $result->getDocument()->get(key: 'id');
        }

        return $this->getHydratedResults(repository: $repository, ids: $ids);
    }

    protected function getRandomSortedQuery(Query\AbstractQuery $query, ?int $seed = 123): Query
    {
        $functionScore = new Query\FunctionScore();
        $functionScore->setBoostMode(mode: Query\FunctionScore::BOOST_MODE_REPLACE);
        $functionScore->setQuery(query: $query);
        $functionScore->setRandomScore(seed: $seed);

        return new Query(query: $functionScore);
    }

    protected function getFiltersForProjectViewerCanSee(string $projectPath, ?User $viewer): array
    {
        if (!$viewer) {
            return [
                (new BoolQuery())->addShould(
                    args: new Term(term: [
                        "{$projectPath}.visibility" => [
                            'value' => ProjectVisibilityMode::VISIBILITY_PUBLIC,
                        ],
                    ])
                ),
            ];
        }
        $visibility = ProjectVisibilityMode::getProjectVisibilityByRoles(user: $viewer);

        return [
            (new BoolQuery())
                ->addShould(args: new Query\Terms(field: "{$projectPath}.authors.id", terms: [$viewer->getId()]))
                ->addShould(
                    args: new Term(term: [
                        "{$projectPath}.visibility" => [
                            'value' => ProjectVisibilityMode::VISIBILITY_PUBLIC,
                        ],
                    ])
                ),
            (new BoolQuery())
                ->addFilter(
                    filter: new Term(term: [
                        "{$projectPath}.visibility" => [
                            'value' => ProjectVisibilityMode::VISIBILITY_CUSTOM,
                        ],
                    ])
                )
                ->addFilter(
                    filter: new Query\Terms(field: "{$projectPath}.restrictedGroupIds", terms: $viewer->getUserGroupIds())
                ),
            (new BoolQuery())
                // @phpstan-ignore-next-line
                ->addFilter(filter: new Query\Terms("{$projectPath}.visibility", $visibility))
                ->addFilter(
                    filter: new Query\Range(fieldName: "{$projectPath}.visibility", args: [
                        'lt' => ProjectVisibilityMode::VISIBILITY_CUSTOM,
                    ])
                ),
        ];
    }

    protected function formatFieldsBoosts(array $fields): array
    {
        $formattedFields = [];
        foreach ($fields as $key => $value) {
            if (!\is_string(value: $key)) {
                $formattedFields[] = $value;
            } else {
                $formattedFields[] = $key . '^' . $value;
            }
        }

        return $formattedFields;
    }

    protected function getCursors(ResultSet $resultSet): array
    {
        $mappedValues = [];

        foreach ($resultSet->getResults() as $key => $result) {
            $mappedValues[$key] = $result->getParam(name: 'sort');
        }

        return $mappedValues;
    }

    protected function applyCursor(Query $query, ?string $cursor): void
    {
        if ($cursor) {
            $query->setParam(key: 'search_after', value: ElasticsearchPaginator::decodeCursor(cursor: $cursor));
        }
    }

    protected function setSortWithId(Query $query, array $sortArgs)
    {
        return $query->setParam(key: 'sort', value: array_merge($sortArgs, ['id' => new \stdClass()]));
    }

    /**
     * @param array<string, mixed> $filters
     */
    protected function filterTrashed(array &$filters, BoolQuery $boolQuery): void
    {
        if (isset($filters['trashed']) && !$filters['trashed']) {
            $boolQuery->addMustNot(args: new Exists(field: 'trashedAt'));
            unset($filters['trashed']);
        }
        unset($filters['trashed']);
    }

    protected function getSort(string $order): array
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

            case 'comments':
                return [
                    'commentsCount' => ['order' => 'desc'],
                    'createdAt' => ['order' => 'desc'],
                ];

            case 'least-popular':
                return [
                    'votesCountNok' => ['order' => 'DESC'],
                    'votesCountOk' => ['order' => 'ASC'],
                    'createdAt' => ['order' => 'DESC'],
                ];

            case 'least-voted':
                $sortField = 'votesCount';
                $sortOrder = 'asc';

                break;

            case 'position':
                $sortField = 'position';
                $sortOrder = 'desc';

                break;

            case 'least-position':
                $sortField = 'position';
                $sortOrder = 'asc';

                break;

            case 'popular':
                return [
                    'votesCountOk' => ['order' => 'DESC'],
                    'votesCountNok' => ['order' => 'ASC'],
                    'createdAt' => ['order' => 'DESC'],
                ];

            case 'voted':
                $sortField = 'votesCount';
                $sortOrder = 'desc';

                break;

            default:
                throw new \RuntimeException(message: 'Unknown order: ' . $order);

                break;
        }

        return [$sortField => ['order' => $sortOrder]];
    }

    private function createObjectTypeFilter(?string $type = null): Term
    {
        if (null === $type) {
            $type = $this->type;
            if (null === $type) {
                throw new \RuntimeException(message: 'Type is not specified!');
            }
        }

        return new Term(term: ['objectType' => $type]);
    }
}
