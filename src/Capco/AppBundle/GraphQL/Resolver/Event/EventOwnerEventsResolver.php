<?php

namespace Capco\AppBundle\GraphQL\Resolver\Event;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Enum\EventOrderField;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Search\EventSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class EventOwnerEventsResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly EventSearch $eventSearch,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Argument $args, ?User $viewer): ConnectionInterface
    {
        $this->protectArguments(args: $args);

        try {
            $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
                $args,
                $viewer
            ) {
                $filters = [];
                $orderBy = $args->offsetExists(offset: 'orderBy')
                    ? $args->offsetGet(offset: 'orderBy')
                    : ['field' => EventOrderField::START_AT, 'direction' => OrderDirection::ASC];

                $search = $args->offsetGet(offset: 'search') ?? null;
                $affiliations = $args->offsetGet(offset: 'affiliations') ?? null;
                $filters['status'] = $args->offsetGet(offset: 'status') ?? null;
                $onlyWhenAuthor = $args->offsetGet(offset: 'onlyWhenAuthor') ?? false;

                return $this->eventSearch->searchEvents(
                    cursor: $cursor,
                    limit: $limit,
                    terms: $search,
                    providedFilters: $filters,
                    orderBy: $orderBy,
                    affiliations: $affiliations,
                    user: $viewer,
                    onlyWhenAuthor: $onlyWhenAuthor,
                    showProjectAdmin: true
                );
            });

            return $paginator->auto(args: $args);
        } catch (\RuntimeException $exception) {
            $this->logger->error(
                message: __METHOD__
                    . ' : '
                    . $exception->getMessage()
                    . ' -> '
                    . var_export(value: $args->getArrayCopy(), return: true)
            );

            throw new \RuntimeException(message: 'Could not find events');
        }
    }
}
