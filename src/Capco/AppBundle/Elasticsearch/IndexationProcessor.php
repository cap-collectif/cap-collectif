<?php

namespace Capco\AppBundle\Elasticsearch;

use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class IndexationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly Indexer $indexer,
        private readonly LoggerInterface $logger
    ) {}

    public function process(Message $message, array $options): bool
    {
        $this->logger->info(message: 'Asynchronous indexation of: {json}', context: ['json' => $message->getBody()]);
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        if (!isset($json['class'], $json['id'])) {
            $this->logger->warning(message: 'Invalid message: ' . $message->getBody());

            return true;
        }

        $this->indexer->index(entityFQN: $json['class'], identifier: $json['id']);
        $this->indexer->finishBulk();

        return true;
    }
}
