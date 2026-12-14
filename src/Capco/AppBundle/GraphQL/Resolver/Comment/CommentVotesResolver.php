<?php

namespace Capco\AppBundle\GraphQL\Resolver\Comment;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Search\VoteSearch;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class CommentVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly VoteSearch $voteSearch
    ) {}

    public function __invoke(Comment $comment, Argument $args): ConnectionInterface
    {
        $totalCount = 0;
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $comment,
            &$totalCount
        ) {
            $response = $this->voteSearch->searchCommentVotes(comment: $comment, limit: $limit, cursor: $cursor);
            $totalCount = $response->getTotalCount();

            return $response;
        });

        $connection = $paginator->auto(args: $args);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
