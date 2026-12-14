<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Question;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\LogicJump;
use Capco\AppBundle\Enum\JumpsOrderField;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\Repository\LogicJumpRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class QuestionJumpsDataLoader extends BatchDataLoader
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
        private readonly LogicJumpRepository $repository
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
        $ids = [];

        foreach ($keys as $index => $key) {
            $ids[$index] = $key['question']->getId();
        }

        $jumps = $this->repository->findBy(criteria: ['origin' => $ids]);
        $orderBy = $keys[0]['args']->offsetGet('orderBy');
        [$field, $direction] = [$orderBy['field'], $orderBy['direction']];

        $transform = static function (int $id) use ($field, $direction, $jumps) {
            $filtered = array_filter(array: $jumps, callback: static fn (LogicJump $jump) => $jump->getOrigin()->getId() === $id);
            usort(array: $filtered, callback: static function (LogicJump $a, LogicJump $b) use ($direction, $field) {
                if (JumpsOrderField::POSITION === $field) {
                    return OrderDirection::ASC === $direction
                        ? $a->getPosition() <=> $b->getPosition()
                        : $b->getPosition() <=> $a->getPosition();
                }

                throw new \InvalidArgumentException(message: sprintf('Unknown sort field "%s" for Logic Jump.', $field));
            });

            return new ArrayCollection(elements: $filtered);
        };

        $results = [];

        foreach ($ids as $key2 => $id) {
            $results[$key2] = $transform(id: $id);
        }

        return $this->getPromiseAdapter()->createAll($results);
    }

    protected function serializeKey($key): array
    {
        return [
            'questionId' => $key['question']->getId(),
            'args' => $key['args']->getArrayCopy(),
        ];
    }
}
