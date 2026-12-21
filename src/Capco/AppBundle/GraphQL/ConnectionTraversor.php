<?php

namespace Capco\AppBundle\GraphQL;

use Capco\AppBundle\Utils\Arr;
use Overblog\GraphQLBundle\Request\Executor;
use Psr\Log\LoggerInterface;

class ConnectionTraversor
{
    protected $executor;
    protected $logger;

    public function __construct(Executor $executor, LoggerInterface $logger)
    {
        $this->executor = $executor;
        $this->logger = $logger;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function traverse(
        array $data,
        string $path,
        callable $callback,
        ?callable $renewalQuery = null
    ): void {
        $copied = $data;
        do {
            $connection
                = Arr::path(array: $copied, path: $path)
                ?? (Arr::path(array: $copied, path: "data.node.{$path}") ?? Arr::path(array: $copied, path: "data.{$path}"));
            $edges = Arr::path(array: $connection, path: 'edges');
            $pageInfo = Arr::path(array: $connection, path: 'pageInfo');

            if (!$pageInfo || !isset($pageInfo['endCursor'])) {
                $this->logger->notice('The GraphQL request resulted in `null` pageInfo or missing endCursor.', [
                    'path' => $path,
                    'errors' => $data['errors'] ?? [],
                ]);

                return;
            }

            $endCursor = $pageInfo['endCursor'];

            // In the relay spec, "edges" field is nullable
            // See https://relay.dev/graphql/connections.htm#sec-Edges
            if (!$edges || !\is_array(value: $edges)) {
                $this->logger->notice('The GraphQL request resulted in `null` edges.', [
                    'path' => $path,
                    'errors' => $data['errors'] ?? [],
                ]);

                return;
            }

            if (\count(value: $edges) > 0) {
                foreach ($edges as $edge) {
                    $callback($edge, $pageInfo);
                    if (isset($edge['cursor']) && $edge['cursor'] === $endCursor && isset($pageInfo['hasNextPage']) && true === $pageInfo['hasNextPage']) {
                        if (!$renewalQuery) {
                            return;
                        }
                        $copied = $this->executor
                            ->execute('internal', [
                                'query' => $renewalQuery($pageInfo),
                                'variables' => [],
                            ])
                            ->toArray()
                        ;
                    }
                }
            }
        } while (isset($pageInfo['hasNextPage']) && true === $pageInfo['hasNextPage']);
    }
}
