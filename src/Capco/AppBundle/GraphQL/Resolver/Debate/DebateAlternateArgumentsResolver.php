<?php

namespace Capco\AppBundle\GraphQL\Resolver\Debate;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Interfaces\DebateArgumentInterface;
use Capco\AppBundle\Exception\UnserializableException;
use Capco\AppBundle\Search\DebateSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class DebateAlternateArgumentsResolver implements QueryInterface
{
    final public const ORDER_PUBLISHED_AT = 'PUBLISHED_AT';
    final public const ORDER_VOTE_COUNT = 'VOTE_COUNT';

    public function __construct(
        private readonly DebateSearch $debateSearch
    ) {}

    public function __invoke(Debate $debate, Argument $args, ?User $viewer): ConnectionInterface
    {
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $debate,
            $args,
            $viewer
        ) {
            $cursors = self::decodeCursor(cursor: $cursor);
            $orderBy = DebateArgumentsResolver::getOrderBy(args: $args);

            $forArguments = $this->debateSearch->searchDebateArguments(
                debate: $debate,
                limit: $limit,
                orderBy: $orderBy,
                filters: DebateArgumentsResolver::getFilters(args: $args, viewer: $viewer, value: 'FOR'),
                cursor: $cursors['for']
            );
            $againstArguments = $this->debateSearch->searchDebateArguments(
                debate: $debate,
                limit: $limit,
                orderBy: $orderBy,
                filters: DebateArgumentsResolver::getFilters(args: $args, viewer: $viewer, value: 'AGAINST'),
                cursor: $cursors['against']
            );

            return self::generateResults(
                forArguments: $forArguments->getEntities(),
                againstArguments: $againstArguments->getEntities()
            );
        });

        $totalCount = $this->getTotalCount(debate: $debate, args: $args, viewer: $viewer);

        $connection = $paginator->auto(args: $args);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }

    public static function decodeCursor(?string $cursor): array
    {
        try {
            return $cursor
                ? unserialize(data: base64_decode(string: $cursor), options: ['allowed_classes' => false])
                : [
                    'for' => null,
                    'against' => null,
                ];
        } catch (\Exception) {
            throw new UnserializableException();
        }
    }

    private function getTotalCount(Debate $debate, Argument $args, ?User $viewer): int
    {
        return $this->debateSearch
            ->searchDebateArguments(
                debate: $debate,
                limit: 0,
                orderBy: null,
                filters: DebateArgumentsResolver::getFilters(args: $args, viewer: $viewer)
            )
            ->getTotalCount()
        ;
    }

    private static function generateResults(
        array $forArguments,
        array $againstArguments
    ): ElasticsearchPaginatedResult {
        $alternateArguments = [];
        $cursors = [];
        $i = 0;

        while (isset($forArguments[$i]) || isset($againstArguments[$i])) {
            if (!isset($forArguments[$i])) {
                $forArguments[$i] = null;
            } elseif (!isset($againstArguments[$i])) {
                $againstArguments[$i] = null;
            }
            $alternateArguments[$i] = self::generateAlternateArgument(
                forArgument: $forArguments[$i],
                againstArgument: $againstArguments[$i]
            );
            $cursors[$i] = self::generateHalfCursors(forArgument: $forArguments[$i], againstArgument: $againstArguments[$i]);
            ++$i;
        }

        return new ElasticsearchPaginatedResult(entities: $alternateArguments, cursors: $cursors);
    }

    /**
     * @return array{for: null|DebateArgumentInterface, against: null|DebateArgumentInterface}
     */
    private static function generateAlternateArgument(
        ?DebateArgumentInterface $forArgument,
        ?DebateArgumentInterface $againstArgument
    ): array {
        return [
            'for' => $forArgument,
            'against' => $againstArgument,
        ];
    }

    /**
     * @return array{for: null|string, against: null|string}
     */
    private static function generateHalfCursors(
        ?DebateArgumentInterface $forArgument,
        ?DebateArgumentInterface $againstArgument
    ): array {
        return [
            'for' => $forArgument ? self::encodeHalfCursor(argument: $forArgument) : null,
            'against' => $againstArgument ? self::encodeHalfCursor(argument: $againstArgument) : null,
        ];
    }

    private static function encodeHalfCursor(DebateArgumentInterface $argument): string
    {
        return base64_encode(
            string: serialize(value: [$argument->getCreatedAt()->getTimestamp() * 1000, $argument->getId()])
        );
    }
}
