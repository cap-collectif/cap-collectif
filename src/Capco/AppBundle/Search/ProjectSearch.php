<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\ProjectAffiliation;
use Capco\AppBundle\Enum\ProjectSearchFields;
use Capco\AppBundle\Enum\ProjectStatus;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\UserBundle\Entity\User;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\Exists;
use Elastica\Query\Term;
use Elastica\Result;

class ProjectSearch extends Search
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
    ];
    private const POPULAR = 'POPULAR';
    private const PUBLISHED_AT = 'PUBLISHED_AT';

    public function __construct(
        Index $index,
        private readonly ProjectRepository $projectRepo
    ) {
        parent::__construct(index: $index);
        $this->type = 'project';
    }

    /**
     * @param string[]             $searchFields
     * @param array<string, mixed> $providedFilters
     */
    public function searchProjects(
        int $offset,
        int $limit,
        array $orderBy,
        ?string $term,
        array $providedFilters,
        ?array $affiliations = null,
        ?User $user = null,
        array $searchFields = []
    ): array {
        $additionalSearchFields = [];

        foreach ($searchFields as $field) {
            if (ProjectSearchFields::CREATOR == $field) {
                $additionalSearchFields[] = 'creator.username';
                $additionalSearchFields[] = 'creator.username.std';
            }

            if (ProjectSearchFields::OWNER == $field) {
                $additionalSearchFields[] = 'owner.username';
                $additionalSearchFields[] = 'owner.username.std';
            }
        }

        $boolQuery = new Query\BoolQuery();
        $boolQuery = $this->searchTermsInMultipleFields(
            query: $boolQuery,
            fields: array_merge(self::SEARCH_FIELDS, $additionalSearchFields),
            terms: $term,
            type: 'phrase_prefix'
        );

        if (
            isset($providedFilters['withEventOnly'])
            && true === $providedFilters['withEventOnly']
        ) {
            $withEventOnlyBoolQuery = new Query\BoolQuery();
            $withEventOnlyBoolQuery->addShould(args: new Query\Range(fieldName: 'eventCount', args: ['gt' => 0]));
            $boolQuery->addFilter(filter: $withEventOnlyBoolQuery);
            unset($providedFilters['withEventOnly']);
        }

        if (isset($providedFilters['locale'])) {
            $localeBoolQuery = new Query\BoolQuery();
            $localeBoolQuery
                ->addShould(args: new Term(term: ['locale.id' => ['value' => $providedFilters['locale']]]))
                ->addShould(args: (new Query\BoolQuery())->addMustNot(args: new Exists(field: 'locale')))
            ;
            $boolQuery->addFilter(filter: $localeBoolQuery);
            unset($providedFilters['locale']);
        }

        $hasOwnerAffiliation
            = $user && $affiliations && \in_array(needle: ProjectAffiliation::OWNER, haystack: $affiliations, strict: true);
        if ($hasOwnerAffiliation) {
            $boolQuery->addFilter(filter: new Term(term: ['owner.id' => $user->getId()]));
        }

        $hasAuthorAffiliation
            = $user && $affiliations && \in_array(needle: ProjectAffiliation::AUTHOR, haystack: $affiliations, strict: true);
        if ($hasAuthorAffiliation) {
            $boolQuery->addFilter(filter: new Term(term: ['authors.id' => $user->getId()]));
        }

        foreach ($providedFilters as $key => $value) {
            if ('authors.id' === $key && $value) {
                $boolQuery->addFilter(filter: new Query\Terms(field: $key, terms: [$value]));

                continue;
            }

            if ('projectStatus' === $key) {
                continue;
            }

            if (null !== $value) {
                $boolQuery->addFilter(filter: new Term(term: [$key => ['value' => $value]]));
            }
        }

        $boolQuery->addFilter(filter: new Exists(field: 'id'));

        $query = new Query(query: $boolQuery);

        $query->setSort(sortArgs: $this->getProjectSort(orderBy: $orderBy));

        $query
            ->setSource(params: ['id'])
            ->setFrom(from: $offset)
            ->setSize(size: $limit)
        ;

        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $projects = $this->getHydratedResultsFromResultSet(repository: $this->projectRepo, resultSet: $resultSet);

        if (isset($providedFilters['projectStatus'])) {
            $projectStatus = (int) $providedFilters['projectStatus'];
            $projectStatuses = ProjectStatus::OPENED === (int) $providedFilters['projectStatus'] ? [ProjectStatus::OPENED, ProjectStatus::OPENED_PARTICIPATION] : [$projectStatus];

            $projects = array_filter(array: $projects, callback: fn (Project $project) => \in_array(needle: $project->getCurrentStepState(), haystack: $projectStatuses, strict: true));
        }

        return [
            'projects' => $projects,
            'count' => $resultSet->getTotalHits(),
        ];
    }

    public function getAllContributions(): int
    {
        $query = new Query();
        $query->setSource(params: ['contributionsCount', 'visibility']);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query, options: $this->projectRepo->count(criteria: []));

        $transform = static function (Result $result) {
            if (ProjectVisibilityMode::VISIBILITY_PUBLIC === $result->getData()['visibility']) {
                return $result->getData()['contributionsCount'];
            }

            return 0;
        };

        $mappedValues = [];

        foreach ($resultSet->getResults() as $key => $result) {
            $mappedValues[$key] = $transform(result: $result);
        }

        return array_sum(
            array: $mappedValues
        );
    }

    /**
     * @param array<string, mixed> $orderBy
     *
     * @return array<string, array<string, mixed>>
     */
    private function getProjectSort(array $orderBy): array
    {
        switch ($orderBy['field']) {
            case self::POPULAR:
                return [
                    'contributionsCount' => ['order' => $orderBy['direction']],
                    'createdAt' => ['order' => 'desc'],
                ];

            case self::PUBLISHED_AT:
                $sortField = 'publishedAt';
                $sortOrder = $orderBy['direction'];

                break;

            default:
                throw new \RuntimeException(message: "Unknown order: {$orderBy}");
        }

        return [$sortField => ['order' => $sortOrder]];
    }
}
