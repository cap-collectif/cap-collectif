<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Elasticsearch\Sanitizer;
use Capco\AppBundle\Repository\QuestionChoiceRepository;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Term;

class QuestionChoiceSearch extends Search
{
    private const FUZZINNESS_LEVEL = 2;

    public function __construct(
        Index $index,
        private readonly QuestionChoiceRepository $choiceRepository
    ) {
        parent::__construct(index: $index);
        $this->type = 'questionChoice';
    }

    public function searchQuestionChoices(array $questionDatas): array
    {
        $client = $this->index->getClient();
        $multiSearchQuery = new \Elastica\Multi\Search(client: $client);

        foreach ($questionDatas as $questionData) {
            $searchQuery = $this->index->createSearch();
            $boolQuery = new BoolQuery();

            [$term, $cursor, $limit, $random, $isRandomQuestionChoices, $seed] = [
                $questionData['args']->offsetGet('term'),
                $questionData['args']->offsetGet('after'),
                $questionData['args']->offsetGet('first'),
                $questionData['args']->offsetGet('allowRandomize'),
                $questionData['isRandomQuestionChoices'],
                $questionData['seed'] ?: null,
            ];
            $boolQuery->addFilter(filter: new Term(term: ['question.id' => $questionData['id']]));

            if ($random && $isRandomQuestionChoices) {
                $query = $this->getRandomSortedQuery(query: $boolQuery, seed: $seed);
                $query->setSort(sortArgs: ['_score' => new \stdClass(), 'id' => new \stdClass()]);
                $query->setTrackTotalHits(trackTotalHits: true);
                $this->addObjectTypeFilter(query: $query, type: $this->type);
            } else {
                $query = new Query();
                if (!$term) {
                    $functionScore = new Query\FunctionScore();
                    $functionScore
                        ->setBoostMode(mode: Query\FunctionScore::BOOST_MODE_MAX)
                        ->setScoreMode(mode: Query\FunctionScore::SCORE_MODE_SUM)
                    ;
                    $functionScore->addFieldValueFactorFunction(
                        field: 'position',
                        factor: null,
                        modifier: Query\FunctionScore::FIELD_VALUE_FACTOR_MODIFIER_NONE,
                        missing: 0
                    );
                    $functionScore->setQuery(query: $boolQuery);
                    $query->setQuery(query: $functionScore);
                    $query->setSort(sortArgs: ['_score' => ['order' => 'asc'], 'id' => new \stdClass()]);
                } else {
                    $sanitizedTerm = Sanitizer::escape(query: $term, exclude: [' ']);
                    $boolQuery
                        ->addShould(
                            args: (new Query\MatchPhrasePrefix())
                                ->setFieldQuery(field: 'label', query: $sanitizedTerm)
                                ->setFieldMaxExpansions(field: 'label')
                        )
                        ->addShould(
                            args: (new Query\QueryString(
                                queryString: $sanitizedTerm . '~' . self::FUZZINNESS_LEVEL
                            ))->setFields(fields: ['label'])
                        )
                        ->addShould(args: new Query\MatchQuery(field: 'label', values: $sanitizedTerm))
                    ;
                    $query->setQuery(query: $boolQuery);
                    $query->setSort(sortArgs: ['_score' => ['order' => 'desc'], 'id' => new \stdClass()]);
                    $query->setMinScore(minScore: 0.1);
                }
                $query->setTrackTotalHits(trackTotalHits: true);
                $this->addObjectTypeFilter(query: $query, type: $this->type);
            }

            if ($cursor) {
                $this->applyCursor(query: $query, cursor: $cursor);
            }
            if ($limit) {
                $query->setSize(size: $limit + 1);
            }
            $searchQuery->setQuery(query: $query);
            $multiSearchQuery->addSearch(search: $searchQuery);
        }

        $responses = $multiSearchQuery->search();
        $results = [];
        foreach ($responses->getResultSets() as $key => $resultSet) {
            $results[] = new ElasticsearchPaginatedResult(
                entities: $this->getHydratedResultsFromResultSet(repository: $this->choiceRepository, resultSet: $resultSet),
                cursors: $this->getCursors(resultSet: $resultSet),
                totalCount: $resultSet->getTotalHits()
            );
        }

        return $results;
    }
}
