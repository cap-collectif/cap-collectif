<?php

namespace Capco\AppBundle\Search;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Elasticsearch\Sanitizer;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Repository\AbstractResponseRepository;
use Capco\UserBundle\Entity\User;
use Elastica\Aggregation\AbstractTermsAggregation;
use Elastica\Aggregation\Cardinality;
use Elastica\Aggregation\Terms;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Exists;
use Elastica\Query\Term;
use Elastica\ResultSet;

class ResponseSearch extends Search
{
    public function __construct(
        Index $index,
        private readonly AbstractResponseRepository $responseRepository
    ) {
        parent::__construct(index: $index);
        $this->type = 'response';
    }

    public function countParticipantsByQuestion(
        AbstractQuestion $question,
        bool $withNotConfirmedUser = false
    ): int {
        $boolQuery = $this->getNoEmptyResultQueryBuilder(question: $question, withNotConfirmedUser: $withNotConfirmedUser);

        // we are applying the same filters as getResponsesByQuestion to avoid counting participant that does not reply to optionnal question
        $boolQuery->addFilter(
            filter: (new BoolQuery())
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'objectValue.labels')))
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'objectValue.other')))
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'textValue')))
        );
        $query = new Query(query: $boolQuery);
        $query
            ->setSource(params: ['id'])
            ->setSize(size: 0)
            ->setTrackTotalHits(trackTotalHits: true)
        ;
        $this->addObjectTypeFilter(query: $query, type: $this->type);

        $authenticatedParticipantsAggs = new Cardinality(name: 'authenticatedParticipants');
        $authenticatedParticipantsAggs->setField(field: 'reply.author.id');
        $query->addAggregation(agg: $authenticatedParticipantsAggs);

        $allParticipantsAggs = new Terms(name: 'allParticipants');
        $allParticipantsAggs->setField(field: 'reply.replyType');
        $query->addAggregation(agg: $allParticipantsAggs);

        $resultSet = $this->index->search(query: $query);
        $authenticatedParticipants = $resultSet->getAggregation(name: 'authenticatedParticipants');
        $allParticipants = $resultSet->getAggregation(name: 'allParticipants');

        $anonymousParticipantsCount = 0;
        foreach ($allParticipants['buckets'] as $bucket) {
            if ('replyAnonymous' === $bucket['key']) {
                $anonymousParticipantsCount = $bucket['doc_count'];
            }
        }

        return $authenticatedParticipants['value'] + $anonymousParticipantsCount;
    }

    public function getResponsesByQuestion(
        AbstractQuestion $question,
        bool $withNotConfirmedUser = false,
        ?string $term = null,
        ?string $sentimentFilter = null,
        ?string $category = null,
        ?User $starCrafter = null,
        array $orderBy = ['createdAt' => ['order' => 'desc']],
        int $limit = 20,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = $this->getNoEmptyResultQueryBuilder(question: $question, withNotConfirmedUser: $withNotConfirmedUser);
        $boolQuery->addFilter(
            filter: (new BoolQuery())
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'objectValue.other')))
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'objectValue.labels')))
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'textValue')))
        );

        if ($term) {
            $boolQuery->addFilter(
                filter: (new Query\MatchQuery())
                    ->setFieldQuery(field: 'textValue', query: Sanitizer::escape(query: $term, exclude: [' ']))
                    ->setFieldOperator(field: 'textValue', operator: Query\MatchQuery::OPERATOR_AND)
            );
        }

        if ($sentimentFilter) {
            $boolQuery->addFilter(filter: new Term(term: ['iaSentiment' => strtolower(string: $sentimentFilter)]));
        }

        if ($category) {
            $boolQuery->addFilter(
                filter: (new Query\MatchQuery())
                    ->setFieldQuery(field: 'iaCategory', query: Sanitizer::escape(query: $category, exclude: [' ']))
                    ->setFieldOperator(field: 'iaCategory', operator: Query\MatchQuery::OPERATOR_AND)
            );
        }

        if ($starCrafter) {
            $boolQuery->addFilter(filter: new Term(term: ['starCrafters.id' => ['value' => $starCrafter->getId()]]));
        }

        $boolQuery->addFilter(filter: new Term(term: ['reply.completionStatus' => 'COMPLETED']));

        $query = new Query(query: $boolQuery);
        $this->setSortWithId(query: $query, sortArgs: $orderBy);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id'])->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->responseRepository, resultSet: $resultSet),
            cursors: $cursors,
            totalCount: $resultSet->getTotalHits()
        );
    }

    public function getOtherReponsesByQuestion(
        AbstractQuestion $question,
        int $limit = 20,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = $this->getNoEmptyResultQueryBuilder(question: $question, withNotConfirmedUser: false);
        $boolQuery
            ->addFilter(filter: new Exists(field: 'objectValue'))
            ->addFilter(filter: new Exists(field: 'objectValue.other'))
        ;

        $query = new Query(query: $boolQuery);
        $this->setSortWithId(query: $query, sortArgs: ['createdAt' => ['order' => 'desc']]);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id'])->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->responseRepository, resultSet: $resultSet),
            cursors: $cursors,
            totalCount: $resultSet->getTotalHits()
        );
    }

    public function getQuestionChoiceResponses(
        QuestionChoice $questionChoice,
        bool $withNotConfirmedUser = false,
        int $limit = 20,
        ?string $cursor = null
    ): ElasticsearchPaginatedResult {
        $boolQuery = (new BoolQuery())->addFilter(
            filter: (new BoolQuery())
                ->addShould(
                    args: (new BoolQuery())
                        ->addMustNot(args: new Term(term: ['question.type' => ['value' => 'select']]))
                        ->addFilter(filter: new Exists(field: 'objectValue.labels'))
                        ->addFilter(
                            filter: new Query\Terms(field: 'objectValue.labels', terms: [$questionChoice->getTitle()])
                        )
                )
                ->addShould(
                    args: (new BoolQuery())->addFilter(
                        filter: new Term(term: ['textValue.key' => $questionChoice->getTitle()])
                    )
                )
        );

        if ($question = $questionChoice->getQuestion()) {
            $boolQuery->addFilter(filter: new Term(term: ['question.id' => ['value' => $question->getId()]]));
        }

        if (!$withNotConfirmedUser) {
            $boolQuery->addFilter(filter: new Term(term: ['reply.published' => ['value' => true]]));
        }

        $boolQuery
            ->addFilter(filter: new Exists(field: 'reply'))
            ->addMustNot(args: new Term(term: ['reply.draft' => ['value' => true]]))
            ->addMust(args: new Term(term: ['reply.completionStatus' => ['value' => 'COMPLETED']]))
        ;

        $query = new Query(query: $boolQuery);

        $this->setSortWithId(query: $query, sortArgs: ['createdAt' => ['order' => 'desc']]);
        $this->applyCursor(query: $query, cursor: $cursor);
        $query->setSource(params: ['id'])->setSize(size: $limit);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);
        $resultSet = $this->index->search(query: $query);
        $cursors = $this->getCursors(resultSet: $resultSet);

        return new ElasticsearchPaginatedResult(
            entities: $this->getHydratedResultsFromResultSet(repository: $this->responseRepository, resultSet: $resultSet),
            cursors: $cursors,
            totalCount: $resultSet->getTotalHits()
        );
    }

    public function getTagCloud(AbstractQuestion $question, int $size): ResultSet
    {
        $boolQuery = $this->getNoEmptyResultQueryBuilder(question: $question, withNotConfirmedUser: false);
        $query = new Query(query: $boolQuery);
        $query->setSize(size: 0);
        $agg = new Terms(name: 'tagCloud');
        $agg->setOrder(order: '_count', direction: 'desc');
        $agg->setField(field: 'textValue.tag')->setSize(size: $size);
        $agg = $this->setTagCloudBucketMinOccurrences(agg: $agg, question: $question);
        $query->addAggregation(agg: $agg);
        $this->addObjectTypeFilter(query: $query, type: $this->type);
        $query->setTrackTotalHits(trackTotalHits: true);

        return $this->index->search(query: $query);
    }

    private function setTagCloudBucketMinOccurrences(
        AbstractTermsAggregation $agg,
        AbstractQuestion $question
    ): AbstractTermsAggregation {
        $responsesCount = $question->getResponses()->count();
        // We set a different minimumOccurrences value that depends on the responses count of the question.
        $minimumDocumentCount = match (true) {
            $responsesCount <= 10 => 2,
            $responsesCount <= 20 => 3,
            $responsesCount <= 25 => 4,
            default => 5,
        };

        $agg->setMinimumDocumentCount(count: $minimumDocumentCount);

        return $agg;
    }

    private function getNoEmptyResultQueryBuilder(
        AbstractQuestion $question,
        bool $withNotConfirmedUser
    ): BoolQuery {
        $boolQuery = new BoolQuery();

        $boolQuery
            ->addFilter(filter: new Exists(field: 'reply'))
            ->addMustNot(args: new Term(term: ['reply.draft' => ['value' => true]]))
            ->addFilter(filter: new Term(term: ['question.id' => ['value' => $question->getId()]]))
            ->addFilter(filter: new Term(term: ['reply.completionStatus' => 'COMPLETED']))
        ;

        if (!$withNotConfirmedUser) {
            $boolQuery->addFilter(filter: new Term(term: ['reply.published' => ['value' => true]]));
        }

        if (
            $question instanceof MultipleChoiceQuestion
            || ($question instanceof MultipleChoiceQuestion
                && AbstractQuestion::QUESTION_TYPE_SELECT === $question->getType())
        ) {
            $boolQuery
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'objectValue')))
                ->addShould(args: (new BoolQuery())->addFilter(filter: new Exists(field: 'textValue')))
            ;
        }

        if ($question instanceof SimpleQuestion) {
            $boolQuery->addFilter(filter: new Exists(field: 'textValue'));
        }

        if ($question instanceof MediaQuestion) {
            $boolQuery->addFilter(filter: new Exists(field: 'medias'));
        }

        return $boolQuery;
    }
}
