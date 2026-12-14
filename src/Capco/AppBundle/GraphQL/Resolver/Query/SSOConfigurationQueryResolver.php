<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Repository\AbstractSSOConfigurationRepository;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class SSOConfigurationQueryResolver implements QueryInterface
{
    public function __construct(
        protected AbstractSSOConfigurationRepository $ssoConfigurationRepository,
        protected LoggerInterface $logger
    ) {}

    public function __invoke(Arg $args): Connection
    {
        $totalCount = $this->ssoConfigurationRepository->count(criteria: []);
        $input = $args->getArrayCopy();
        $sso = $input['ssoType'] ?? null;
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use ($sso) {
            try {
                return !$sso
                    ? $this->ssoConfigurationRepository
                        ->getPaginated(limit: $limit, offset: $offset)
                        ->getIterator()
                        ->getArrayCopy()
                    : $this->ssoConfigurationRepository
                        ->findSsoByType(limit: $limit, offset: $offset, type: $sso)
                        ->getIterator()
                        ->getArrayCopy()
                ;
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'Find SSO configurations failed.');
            }
        });

        $connection = $paginator->auto(args: $args, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
