<?php

namespace Capco\AppBundle\Elasticsearch;

use Overblog\GraphQLBundle\Definition\ArgumentInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class ElasticsearchPaginator
{
    /** @var callable */
    private $fetcher;

    /** @var ElasticsearchConnectionBuilder */
    private $elasticsearchConnectionBuilder;

    public function __construct(
        callable $fetcher,
        ?ElasticsearchConnectionBuilder $elasticsearchConnectionBuilder = null
    ) {
        $this->fetcher = $fetcher;
        $this->elasticsearchConnectionBuilder
            = $elasticsearchConnectionBuilder ?: new ElasticsearchConnectionBuilder();
    }

    /**
     * @return ConnectionInterface|object A connection or a promise
     */
    public function backward(ArgumentInterface $args): ConnectionInterface
    {
        $limit = $args['last'] ?? null;
        $before = $args['before'] ?? null;
        $cursor = $before;

        /** @var ElasticsearchPaginatedResult $results */
        $results = \call_user_func($this->fetcher, $cursor, $limit ? $limit + 1 : $limit);

        $connection = $this->handleEntities(
            entities: $results->getEntities(),
            callback: fn ($entities) => $this->elasticsearchConnectionBuilder->connectionFromArraySlice(
                arraySlice: $entities,
                args: $args,
                meta: [
                    'sliceStart' => 0,
                    'arrayLength' => \count(value: $results->getEntities()),
                    'cursors' => $results->getCursors(),
                ]
            )
        );
        $connection->setTotalCount(totalCount: $results->getTotalCount());

        return $connection;
    }

    public function forward(ArgumentInterface $args): ConnectionInterface
    {
        $limit = $args['first'] ?? null;
        $after = $args['after'] ?? null;
        $cursor = $after;

        /** @var ElasticsearchPaginatedResult $results */
        $results = \call_user_func($this->fetcher, $cursor, $limit ? $limit + 1 : $limit);

        $connection = $this->handleEntities(entities: $results->getEntities(), callback: fn ($entities) => $this->elasticsearchConnectionBuilder->connectionFromArraySlice(
            arraySlice: $entities,
            args: $args,
            meta: [
                'sliceStart' => 0,
                'arrayLength' => \count(value: $results->getEntities()),
                'cursors' => $results->getCursors(),
            ]
        ));
        $connection->setTotalCount(totalCount: $results->getTotalCount());

        return $connection;
    }

    /**
     * @return ConnectionInterface|object A connection or a promise
     */
    public function auto(ArgumentInterface $args): ConnectionInterface
    {
        if (isset($args['last'])) {
            $connection = $this->backward(args: $args);
        } else {
            $connection = $this->forward(args: $args);
        }

        return $connection;
    }

    public static function decodeCursor(string $cursor): array
    {
        return unserialize(data: base64_decode(string: $cursor), options: ['allowed_classes' => false]);
    }

    public static function encodeCursor(array $cursor): string
    {
        return base64_encode(string: serialize(value: $cursor));
    }

    /**
     * @param array|object $entities An array of entities to paginate or a promise
     *
     * @return ConnectionInterface|object A connection or a promise
     */
    private function handleEntities($entities, callable $callback): ConnectionInterface
    {
        return $callback($entities);
    }
}
