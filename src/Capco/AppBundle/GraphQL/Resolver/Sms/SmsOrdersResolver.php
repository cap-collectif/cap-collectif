<?php

namespace Capco\AppBundle\GraphQL\Resolver\Sms;

use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\SmsOrderRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class SmsOrdersResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly SmsOrderRepository $repository
    ) {}

    public function __invoke(Argument $args): ConnectionInterface
    {
        $filter = $args->offsetGet(offset: 'filter') ?? null;
        $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $this->repository->findPaginated(
            offset: $offset,
            limit: $limit,
            filter: $filter
        ));

        return $paginator->auto(args: $args, total: $this->repository->countAll(filter: $filter));
    }
}
