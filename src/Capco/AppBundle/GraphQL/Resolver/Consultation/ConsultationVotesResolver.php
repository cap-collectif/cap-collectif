<?php

namespace Capco\AppBundle\GraphQL\Resolver\Consultation;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Search\VoteSearch;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Argument as Args;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class ConsultationVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly VoteSearch $voteSearch,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Consultation $consultation, Args $args): ConnectionInterface
    {
        if (empty($args->getArrayCopy())) {
            $args = new Argument(rawArguments: [
                'first' => 0,
            ]);
        }
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $consultation
        ) {
            try {
                return $this->voteSearch->searchConsultationVotes(consultation: $consultation, limit: $limit, cursor: $cursor);
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: $exception->getMessage());
            }
        });

        return $paginator->auto(args: $args);
    }
}
