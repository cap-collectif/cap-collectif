<?php

namespace spec\Capco\AppBundle\GraphQL\Resolver\Question;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\GraphQL\Resolver\Question\QuestionTagCloudResolver;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Search\ResponseSearch;
use Elastica\ResultSet;
use Overblog\GraphQLBundle\Definition\Argument;
use PhpSpec\ObjectBehavior;
use Symfony\Contracts\Cache\ItemInterface;

class QuestionTagCloudResolverSpec extends ObjectBehavior
{
    public function let(ResponseSearch $responseSearch, RedisCache $cache, QuestionnaireResultsAccessResolver $resultsAccess): void
    {
        $this->beConstructedWith($responseSearch, $cache, $resultsAccess);
    }

    public function it_is_initializable(): void
    {
        $this->shouldHaveType(QuestionTagCloudResolver::class);
    }

    public function it_should_return_tag_cloud_without_cache(
        RedisCache $cache,
        ResponseSearch $responseSearch,
        SimpleQuestion $question,
        ItemInterface $cacheItem,
        ResultSet $resultSet,
        QuestionnaireResultsAccessResolver $resultsAccess
    ): void {
        $args = new Argument();
        $resultsAccess->canViewQuestionResults(question: $question, context: null)->willReturn(true);
        $results = [
            [
                'value' => 'bonsoir',
                'occurrencesCount' => 5,
            ],
            [
                'value' => 'bonjour',
                'occurrencesCount' => 4,
            ],
        ];
        $question->getQuestionnaire()->willReturn(null);
        $question->getId()->willReturn('question1');
        $args->offsetSet(offset: 'size', value: 2);
        $cache
            ->getItem(key: QuestionTagCloudResolver::CACHE_KEY . '-question1-2')
            ->willReturn($cacheItem)
            ->shouldBeCalled()
        ;
        $cacheItem->isHit()->willReturn(false);
        $resultSet->getAggregation(name: 'tagCloud')->willReturn([
            'doc_count_error_upper_bound' => 0,
            'sum_other_doc_count' => 137,
            'buckets' => [
                [
                    'key' => 'bonsoir',
                    'doc_count' => 5,
                ],
                [
                    'key' => 'bonjour',
                    'doc_count' => 4,
                ],
            ],
        ]);
        $responseSearch->getTagCloud(question: $question, size: 2)->willReturn($resultSet);
        $cacheItem
            ->expiresAfter(time: RedisCache::ONE_HOUR)
            ->shouldBeCalled()
            ->willReturn($cacheItem)
        ;
        $cacheItem
            ->set(value: $results)
            ->shouldBeCalled()
            ->willReturn($cacheItem)
        ;
        $cache
            ->save(item: $cacheItem)
            ->willReturn(true)
            ->shouldBeCalled()
        ;
        $this->__invoke($question, $args)->shouldReturn($results);
    }

    public function it_should_return_tag_cloud_with_cache(
        RedisCache $cache,
        ResponseSearch $responseSearch,
        SimpleQuestion $question,
        ItemInterface $cacheItem,
        ResultSet $resultSet,
        QuestionnaireResultsAccessResolver $resultsAccess
    ): void {
        $args = new Argument();
        $resultsAccess->canViewQuestionResults(question: $question, context: null)->willReturn(true);
        $results = [
            [
                'value' => 'bonsoir',
                'occurrencesCount' => 5,
            ],
            [
                'value' => 'bonjour',
                'occurrencesCount' => 4,
            ],
        ];
        $cacheItem->set(value: $results);
        $question->getQuestionnaire()->willReturn(null);
        $question->getId()->willReturn('question2');
        $args->offsetSet(offset: 'size', value: 2);
        $cache
            ->getItem(key: QuestionTagCloudResolver::CACHE_KEY . '-question2-2')
            ->willReturn($cacheItem)
            ->shouldBeCalled()
        ;
        $cacheItem->isHit()->willReturn(true);
        $cacheItem->get()->willReturn($results);
        $this->__invoke($question, $args)->shouldReturn($results);
    }

    public function it_should_refuse_access_before_reading_cache_or_searching(
        RedisCache $cache,
        ResponseSearch $responseSearch,
        SimpleQuestion $question,
        QuestionnaireResultsAccessResolver $resultsAccess
    ): void {
        $args = new Argument();
        $resultsAccess->canViewQuestionResults(question: $question, context: null)->willReturn(false);
        $cache->getItem(key: \Prophecy\Argument::any())->shouldNotBeCalled();
        $responseSearch->getTagCloud(question: \Prophecy\Argument::cetera())->shouldNotBeCalled();

        $this->__invoke($question, $args)->shouldReturn([]);
    }
}
