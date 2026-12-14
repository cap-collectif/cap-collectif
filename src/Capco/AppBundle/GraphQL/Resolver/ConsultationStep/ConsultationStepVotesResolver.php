<?php

namespace Capco\AppBundle\GraphQL\Resolver\ConsultationStep;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Search\VoteSearch;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Argument as Args;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class ConsultationStepVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly VoteSearch $voteSearch,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(ConsultationStep $consultationStep, Args $args): ConnectionInterface
    {
        if (empty($args->getArrayCopy())) {
            $args = new Argument(rawArguments: [
                'first' => 0,
            ]);
        }
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $consultationStep
        ) {
            try {
                return $this->voteSearch->searchConsultationStepVotes(
                    consultationStep: $consultationStep,
                    limit: $limit,
                    cursor: $cursor
                );
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: $exception->getMessage());
            }
        });

        return $paginator->auto(args: $args);
    }
}
