<?php

namespace Capco\AppBundle\GraphQL\Resolver\Event;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class EventDistrictsResolver implements QueryInterface
{
    public function __construct(
        private readonly GlobalDistrictRepository $globalDistrictRepository
    ) {}

    public function __invoke(
        Event $event,
        Argument $args
    ): ConnectionInterface {
        $totalCount = $this->globalDistrictRepository->countByEvent(event: $event);
        $paginator = new Paginator(
            fetcher: fn (int $offset, int $limit) => $this->globalDistrictRepository->findByEvent(event: $event, offset: $offset, limit: $limit)
        );

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
