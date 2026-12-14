<?php

namespace Capco\AppBundle\GraphQL\Resolver\Event;

use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class OwnerEventsResolver implements QueryInterface
{
    public function __construct(
        private readonly EventRepository $repository,
        private readonly EntityManagerInterface $em
    ) {}

    public function __invoke(Owner $owner, Argument $args): ConnectionInterface
    {
        $status = $args->offsetGet(offset: 'status');
        $query = $args->offsetGet(offset: 'search');
        $orderBy = $args->offsetGet(offset: 'orderBy');
        $hideDeletedEvents = $args->offsetGet(offset: 'hideDeletedEvents');
        $hideUnpublishedEvents = $args->offsetGet(offset: 'hideUnpublishedEvents');
        $isFuture = $args->offsetGet(offset: 'isFuture');
        $emFilters = $this->em->getFilters();
        $emFilters->enable(name: 'softdeleted');
        if (!$hideDeletedEvents) {
            $emFilters->disable(name: 'softdeleted');
        }

        $options = [];
        if ($status) {
            $options['status'] = $status;
        }
        if ($query) {
            $options['query'] = $query;
        }
        if (isset($orderBy['field'], $orderBy['direction'])) {
            $options['orderBy'] = $orderBy;
        }
        if ($hideUnpublishedEvents) {
            $options['hideUnpublishedEvents'] = $hideUnpublishedEvents;
        }
        if (null !== $isFuture) {
            $options['isFuture'] = $isFuture;
        }

        $paginator = new Paginator(
            fetcher: fn (int $offset, int $limit) => $this->repository->getByOwnerPaginated(owner: $owner, offset: $offset, limit: $limit, options: $options)
        );

        $count = $this->repository->countByOwner(owner: $owner, options: $options);

        $paginatedEvents = $paginator->auto(args: $args, total: $count);

        if (false === $emFilters->isEnabled(name: 'softdeleted')) {
            $emFilters->enable(name: 'softdeleted');
        }

        return $paginatedEvents;
    }
}
