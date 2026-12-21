<?php

namespace Capco\AppBundle\GraphQL\Resolver\Debate;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Enum\ForOrAgainstType;
use Capco\AppBundle\Search\VoteSearch;
use Capco\UserBundle\Entity\User;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class DebateVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly VoteSearch $voteSearch,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(
        Debate $debate,
        Argument $args,
        ?User $viewer = null
    ): ConnectionInterface {
        $filters = $this->getFilters(args: $args, viewer: $viewer);
        $orderBy = $args->offsetGet(offset: 'orderBy');
        $paginator = new ElasticsearchPaginator(
            fetcher: fn (?string $cursor, int $limit) => $this->voteSearch->searchDebateVote(
                debate: $debate,
                filters: $filters,
                limit: $limit,
                orderBy: $orderBy,
                cursor: $cursor
            )
        );

        return $paginator->auto(args: $args);
    }

    /**
     * @return array<string, mixed>
     */
    private function getFilters(Argument $args, ?User $viewer = null): array
    {
        $filters = [];
        if (null !== $args->offsetGet(offset: 'type')) {
            try {
                $type = $args->offsetGet(offset: 'type');
                ForOrAgainstType::checkIsValid(value: $type);
                $filters['voteType'] = $type;
            } catch (UserError $exception) {
                $this->logger->error(message: __METHOD__ . $exception->getMessage());

                throw $exception;
            }
        }

        if ($args->offsetExists(offset: 'isPublished')) {
            $filters['published'] = $args->offsetGet(offset: 'isPublished');
        }

        // An anonymous user or non-admin can only access published data.
        if (null === $viewer || !$viewer->isAdmin()) {
            $filters['published'] = true;
        }

        return $filters;
    }
}
