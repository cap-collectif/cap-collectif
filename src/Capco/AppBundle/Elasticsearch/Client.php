<?php

namespace Capco\AppBundle\Elasticsearch;

use Elastica\Client as BaseClient;
use Elastica\Request;
use Elastica\Response;
use Psr\Log\LoggerInterface;

class Client extends BaseClient
{
    public function __construct(
        array $config = [],
        ?callable $callback = null,
        ?LoggerInterface $logger = null,
        private readonly bool $debug = false
    ) {
        parent::__construct(config: $config, callback: $callback, logger: $logger);
    }

    public function request(
        $path,
        $method = Request::GET,
        $data = [],
        array $query = [],
        $contentType = Request::DEFAULT_CONTENT_TYPE
    ): Response {
        // ES < 7 compatibility, always count real total
        if (str_contains(haystack: $path, needle: '_search') && \is_array(value: $query)) {
            $query['track_total_hits'] = true;
        }

        if (!$this->debug) {
            return parent::request(path: $path, method: $method, data: $data, query: $query);
        }

        $start = microtime(as_float: true);
        $response = parent::request(path: $path, method: $method, data: $data, query: $query);
        $responseData = $response->getData();

        if (isset($responseData['took'], $responseData['hits'])) {
            $this->logQuery(
                path: $path,
                method: $method,
                data: $data,
                query: $query,
                start: $start,
                engineMS: $response->getEngineTime(),
                itemCount: $responseData['hits']['total']['value'],
                response: $responseData
            );
        } else {
            $this->logQuery(path: $path, method: $method, data: $data, query: $query, start: $start);
        }

        return $response;
    }

    private function logQuery(
        string $path,
        string $method,
        $data,
        array $query,
        $start,
        float $engineMS = 0.0,
        int $itemCount = 0,
        ?array $response = null
    ): void {
        if ($this->_logger instanceof ElasticsearchLogger) {
            $time = microtime(as_float: true) - $start;
            $connection = $this->getLastRequest()->getConnection();

            $connection_array = [
                'host' => $connection->getHost(),
                'port' => $connection->getPort(),
                'transport' => $connection->getTransport(),
                'headers' => $connection->hasConfig(key: 'headers')
                    ? $connection->getConfig(key: 'headers')
                    : [],
            ];
            $this->_logger->logQuery(
                path: $path,
                method: $method,
                data: $data,
                time: $time,
                connection: $connection_array,
                query: $query,
                engineTime: $engineMS,
                itemCount: $itemCount,
                response: $response
            );
        }
    }
}
