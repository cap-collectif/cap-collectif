<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Question;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\Search\QuestionChoiceSearch;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class QuestionChoicesDataLoader extends BatchDataLoader
{
    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache,
        private readonly QuestionChoiceSearch $questionChoiceSearch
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

    public function all(array $keys)
    {
        $questionsDatas = [];

        foreach ($keys as $index => $key2) {
            $questionsDatas[$index] = [
                'id' => $key2['question']->getId(),
                'isRandomQuestionChoices' => $key2['question']->isRandomQuestionChoices(),
                'args' => $key2['args'],
                'seed' => $key2['seed'],
            ];
        }

        $paginatedResults = $this->questionChoiceSearch->searchQuestionChoices(questionDatas: $questionsDatas);

        $results = [];
        if (!empty($paginatedResults)) {
            foreach ($keys as $i => $key) {
                $paginator = new ElasticsearchPaginator(fetcher: static fn (?string $cursor, int $limit) => $paginatedResults[$i]);
                $results[] = $paginator->auto(args: $key['args']);
            }
        }

        return $this->getPromiseAdapter()->createAll($results);
    }

    protected function serializeKey($key): array
    {
        return [
            'id' => $key['question']->getId(),
            'isRandomQuestionChoices' => $key['question']->isRandomQuestionChoices(),
            'args' => $key['args']->getArrayCopy(),
            'seed' => $key['seed'],
        ];
    }
}
