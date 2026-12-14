<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticaToDoctrineTransformer;
use Elastica\Index;
use Elastica\Query;

class GlobalSearch extends Search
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
        'username',
        'username.std',
        'biography',
        'biography.std',
        'proposalTitle',
        'proposalTitle.std',
        'proposalBody',
        'proposalBody.std',
    ];

    final public const FILTERED_OUT_TYPES = ['reply'];

    protected $transformer;

    public function __construct(Index $index, ElasticaToDoctrineTransformer $transformer)
    {
        parent::__construct(index: $index);
        $this->transformer = $transformer;
    }

    public function search($page, $terms, $sortField, $sortOrder, $type = 'all'): array
    {
        $boolQuery = new Query\BoolQuery();
        $boolQuery = $this->searchTermsInMultipleFields(
            query: $boolQuery,
            fields: self::SEARCH_FIELDS,
            terms: $terms,
            type: 'phrase_prefix'
        );

        $query = new Query(query: $boolQuery);
        $query->setSort(sortArgs: [
            $sortField => ['order' => $sortOrder],
        ]);

        $pagination = self::RESULTS_PER_PAGE;
        $from = ($page - 1) * $pagination;
        $query->setFrom(from: $from);
        $query->setSize(size: $pagination);

        if ('all' === $type) {
            foreach (self::FILTERED_OUT_TYPES as $filteredOutType) {
                $this->addObjectNotTypeFilter(query: $query, type: $filteredOutType);
            }
        } else {
            $this->addObjectTypeFilter(query: $query, type: $type);
        }

        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $results = $this->transformer->hybridTransform($resultSet->getResults());

        return [
            'count' => $resultSet->getTotalHits(),
            'results' => $results,
            'pages' => ceil(num: $resultSet->getTotalHits() / $pagination),
        ];
    }
}
