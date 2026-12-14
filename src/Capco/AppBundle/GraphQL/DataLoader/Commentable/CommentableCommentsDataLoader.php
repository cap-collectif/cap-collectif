<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Commentable;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventComment;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostComment;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\DataLoaderUtils;
use Capco\AppBundle\GraphQL\DataLoader\EntityRepositoryLinker;
use Capco\AppBundle\Model\CommentableInterface;
use Capco\AppBundle\Repository\EventCommentRepository;
use Capco\AppBundle\Repository\PostCommentRepository;
use Capco\AppBundle\Repository\ProposalCommentRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Proxy\Proxy;
use Doctrine\ORM\EntityRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class CommentableCommentsDataLoader extends BatchDataLoader
{
    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        private readonly ProposalCommentRepository $proposalCommentRepository,
        private readonly EventCommentRepository $eventCommentRepository,
        private readonly PostCommentRepository $postCommentRepository,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache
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

    public function invalidate(string $commentableId): void
    {
        $this->cache->invalidateTags([$commentableId]);
    }

    public function all(array $keys)
    {
        $results = [];
        if ($this->debug) {
            $mappedKeys = [];

            foreach ($keys as $index => $key2) {
                $mappedKeys[$index] = $this->serializeKey(key: $key2);
            }

            $this->logger->info(
                message: __METHOD__
                    . 'called for keys : '
                    . var_export(
                        value: $mappedKeys,
                        return: true
                    )
            );
        }

        $entityIdMaps = $this->getEntitiesMapping(keys: $keys);
        // For the global query with all ids
        $viewer = $keys[0]['viewer'];
        $field = $keys[0]['orderBy']['field'] ?? 'PUBLISHED_AT';
        $direction = $keys[0]['orderBy']['direction'] ?? 'DESC';
        $offset = 0;
        // To get all comments
        $limit = 10000;

        $commentables = [];
        $totalCounts = [];
        $totalCountWithAnswersArray = [];
        // For each type of entity we do three queries to get all the:
        // - entities
        // - totalCounts
        // - totalCountsWithAnswers
        // We store the answer in an array with the type as a key to retrieve more quickly
        // each entity in the second step
        foreach ($entityIdMaps as $entityLinker) {
            $type = $entityLinker->getType();
            $entityKeys = $entityLinker->getEntities();
            $batchCommentableIds = [];

            foreach ($entityKeys as $index => $key2) {
                $batchCommentableIds[$index] = $key2['commentable']->getId();
            }

            $totalCounts[$type] = $entityLinker
                ->getRepository()
                ->countByCommentableIdsComments($type, $batchCommentableIds, $viewer)
            ;
            $totalCountWithAnswersArray[
                $type
            ] = $entityLinker
                ->getRepository()
                ->countCommentsAndAnswersByCommentableIds($type, $batchCommentableIds, $viewer)
            ;
            $commentables[$type] = $entityLinker
                ->getRepository()
                ->getByCommentableIds(
                    $type,
                    $batchCommentableIds,
                    $offset,
                    $limit,
                    $field,
                    $direction,
                    $viewer
                )
            ;
        }

        // We loop over $keys as we want to keep the same order for the answer as the user requested
        foreach ($keys as $key) {
            $type = $this->getRealClass(object: $key['commentable']);
            // Thank to our mapping we search immediately our entity in an array containing only entities
            // of the same type.
            // We have to do it for the entities...
            $entitiesForKey = array_values(
                array: array_filter(array: $commentables[$type], callback: fn ($commentable) => $this->getIdAccordingToType(type: $type, commentable: $commentable)
                    === $key['commentable']->getId())
            );
            DataLoaderUtils::getAfterOffset(results: $entitiesForKey, key: $key);
            DataLoaderUtils::getBeforeOffset(results: $entitiesForKey, key: $key);
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $entitiesForKey ?: []);
            // ... for the totalCount...
            $totalCountKey = array_search(
                needle: $key['commentable']->getId(),
                haystack: array_column(array: $totalCounts[$type], column_key: 'commentable_id'),
                strict: true
            );
            // ... and for the totalCountWithAnswer
            $totalCountWithAnswersKey = array_search(
                needle: $key['commentable']->getId(),
                haystack: array_column(array: $totalCountWithAnswersArray[$type], column_key: 'commentable_id'),
                strict: true
            );

            $totalCount
                = false !== $totalCountKey
                    ? (int) $totalCounts[$type][$totalCountKey]['totalCount']
                    : 0;
            $totalCountWithAnswers
                = false !== $totalCountWithAnswersKey
                    ? (int) $totalCountWithAnswersArray[$type][$totalCountWithAnswersKey][
                        'totalCount'
                    ]
                    : 0;

            $connection = $paginator->auto(args: $key['args'], total: $totalCount);
            $connection->{'totalCountWithAnswers'} = $totalCountWithAnswers;
            $results[] = $connection;
        }

        return $this->getPromiseAdapter()->createAll($results);
    }

    public function getEntitiesMapping(array $keys): array
    {
        $entityIdMaps = [];
        foreach ($keys as $key) {
            $className = $this->getRealClass(object: $key['commentable']);
            if (!isset($entityIdMaps[$className])) {
                $entityIdMaps[$className] = new EntityRepositoryLinker(
                    type: $className,
                    repository: $this->getCommentableRepositoryWithType(type: $className),
                    entities: []
                );
            }
            $entityIdMaps[$className]->addEntity(entity: $key);
        }

        return $entityIdMaps;
    }

    public function resolve(CommentableInterface $commentable, Argument $args, $viewer): Connection
    {
        /** @var ProposalCommentRepository $repository */
        $repository = $this->getCommentableRepository(commentable: $commentable);
        $viewer = $viewer instanceof User ? $viewer : null;

        $paginator = new Paginator(fetcher: function (?int $offset, ?int $limit) use (
            $repository,
            $commentable,
            $viewer,
            $args
        ) {
            if (0 === $offset && 0 === $limit) {
                return [];
            }
            [$field, $direction] = [
                $args->offsetGet(offset: 'orderBy')['field'],
                $args->offsetGet(offset: 'orderBy')['direction'],
            ];

            return $repository
                ->getByCommentable(commentable: $commentable, offset: $offset, limit: $limit, field: $field, direction: $direction, viewer: $viewer)
                ->getIterator()
                ->getArrayCopy()
            ;
        });

        $totalCount = $repository->countCommentsByCommentable(commentable: $commentable, viewer: $viewer);

        $totalCountWithAnswers = $repository->countCommentsAndAnswersByCommentable(
            commentable: $commentable,
            viewer: $viewer
        );

        $connection = $paginator->auto(args: $args, total: $totalCount);

        $connection->{'totalCountWithAnswers'} = $totalCountWithAnswers;

        return $connection;
    }

    protected function serializeKey($key): array
    {
        return [
            'commentableId' => $key['commentable']->getId(),
            'isAdmin' => $key['viewer'] ? $key['viewer']->isAdmin() : false,
            'args' => $key['args']->getArrayCopy(),
        ];
    }

    protected function getCacheTag($key): array
    {
        return [$key['commentable']->getId()];
    }

    private function getIdAccordingToType(string $type, $commentable): ?string
    {
        switch ($type) {
            case Proposal::class:
                return $commentable->getProposal()->getId();

            case ProposalComment::class:
                return $commentable->getParent()->getId();

            case Event::class:
                return $commentable->getEvent()->getId();

            case EventComment::class:
                return $commentable->getParent()->getId();

            case Post::class:
                return $commentable->getPost()->getId();

            case PostComment::class:
                return $commentable->getParent()->getId();

            default:
                return null;
        }
    }

    private function getCommentableRepositoryWithType(string $type): ?EntityRepository
    {
        switch ($type) {
            case Proposal::class:
            case ProposalComment::class:
                return $this->proposalCommentRepository;

            case Event::class:
            case EventComment::class:
                return $this->eventCommentRepository;

            case Post::class:
            case PostComment::class:
                return $this->postCommentRepository;

            default:
                return null;
        }
    }

    private function getCommentableRepository(CommentableInterface $commentable): ?EntityRepository
    {
        return match (true) {
            $commentable instanceof Proposal, $commentable instanceof ProposalComment => $this->proposalCommentRepository,
            $commentable instanceof Event, $commentable instanceof EventComment => $this->eventCommentRepository,
            $commentable instanceof Post, $commentable instanceof PostComment => $this->postCommentRepository,
            default => null,
        };
    }

    private function getRealClass($object): string
    {
        if ($object instanceof Proxy) {
            $reflect = new \ReflectionClass(objectOrClass: $object);

            // This gets the real object, the one that the Proxy extends
            return $reflect->getParentClass()->name;
        }

        return $object::class;
    }
}
