<?php

namespace Capco\AppBundle\GraphQL\Resolver\Consultation;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Search\UserSearch;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class ConsultationContributorsResolver implements QueryInterface
{
    public function __construct(
        private readonly UserSearch $userSearch,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Consultation $consultation, Arg $args): ConnectionInterface
    {
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, $limit) use (
            $consultation
        ) {
            try {
                return $this->userSearch->getContributorsByConsultation(
                    consultation: $consultation,
                    limit: $limit,
                    cursor: $cursor
                );
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'Find contributors failed.');
            }
        });

        return $paginator->auto(args: $args);
    }
}
