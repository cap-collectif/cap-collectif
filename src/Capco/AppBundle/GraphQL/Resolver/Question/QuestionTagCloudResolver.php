<?php

namespace Capco\AppBundle\GraphQL\Resolver\Question;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Search\ResponseSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class QuestionTagCloudResolver implements QueryInterface
{
    final public const CACHE_KEY = 'questionTagCloudData-v2';

    public function __construct(
        private readonly ResponseSearch $responseSearch,
        private readonly RedisCache $cache,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess
    ) {}

    public function __invoke(AbstractQuestion $question, Argument $args, ?User $viewer = null, ?\ArrayObject $context = null): array
    {
        if (!$this->resultsAccess->canViewQuestionResults(question: $question, context: $context)) {
            return [];
        }

        $size = $args->offsetGet(offset: 'size');
        $cachedQuestionTagCloudData = $this->cache->getItem(
            key: self::CACHE_KEY . '-' . $question->getId() . '-' . $size
        );
        if (!$cachedQuestionTagCloudData->isHit()) {
            $tagCloud = [];
            $resultSet = $this->responseSearch->getTagCloud(question: $question, size: $size);
            $tagCloudData = $resultSet->getAggregation(name: 'tagCloud')['buckets'];
            foreach ($tagCloudData as $tagCloudDatum) {
                $tagCloud[] = [
                    'value' => $tagCloudDatum['key'],
                    'occurrencesCount' => $tagCloudDatum['doc_count'],
                ];
            }
            $cachedQuestionTagCloudData->set(value: $tagCloud)->expiresAfter(time: RedisCache::ONE_HOUR);
            $this->cache->save(item: $cachedQuestionTagCloudData);

            return $tagCloud;
        }

        return $cachedQuestionTagCloudData->get();
    }
}
