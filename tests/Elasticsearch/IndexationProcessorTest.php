<?php

namespace Capco\Tests\Elasticsearch;

use Capco\AppBundle\Elasticsearch\IndexationProcessor;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\Proposal;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status legacy
 *
 * @phpunit-reason Exercises deprecated Swarrot processors directly; migrate the behavior to the HTTP or CLI
 * action and the supported message architecture.
 */
class IndexationProcessorTest extends TestCase
{
    /**
     * @dataProvider validMessages
     */
    public function testIndexesMessage(string $class, string $id): void
    {
        $indexer = $this->createMock(Indexer::class);
        $indexer->expects(self::once())->method('index')->with($class, $id);
        $indexer->expects(self::once())->method('finishBulk');

        $processor = new IndexationProcessor(indexer: $indexer, logger: $this->createStub(LoggerInterface::class));

        self::assertTrue(
            $processor->process(message: new Message(body: json_encode(value: compact('class', 'id'), flags: \JSON_THROW_ON_ERROR)), options: [])
        );
    }

    public static function validMessages(): \Generator
    {
        yield 'proposal' => [Proposal::class, 'proposal1'];

        yield 'opinion' => [Opinion::class, 'opinion1'];
    }
}
