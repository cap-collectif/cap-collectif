<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Enum\EventOrderField;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\GraphQL\QueryAnalyzer;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Search\EventSearch;
use GraphQL\Type\Definition\ResolveInfo;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class QueryEventsResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private EventSearch $eventSearch,
        private LoggerInterface $logger,
        private QueryAnalyzer $queryAnalyzer,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    public function __invoke(
        Argument $args,
        ResolveInfo $resolveInfo,
        RequestStack $requestStack
    ): ConnectionInterface {
        $this->protectArguments(args: $args);
        $this->queryAnalyzer->analyseQuery(resolveInfo: $resolveInfo);

        return $this->getEventsConnection(args: $args);
    }

    public function getEventsConnection(Argument $args): ConnectionInterface
    {
        try {
            $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
                $args
            ) {
                $filters = [];
                $search = null;
                $orderBy = $args->offsetExists(offset: 'orderBy')
                    ? $args->offsetGet(offset: 'orderBy')
                    : ['field' => EventOrderField::START_AT, 'direction' => OrderDirection::ASC];

                if ($args->offsetExists(offset: 'theme')) {
                    $filters['themes'] = $args->offsetGet(offset: 'theme');
                }

                if ($args->offsetExists(offset: 'district')) {
                    $filters['districts'] = $args->offsetGet(offset: 'district');
                }
                if ($args->offsetExists(offset: 'project')) {
                    $filters['projects'] = GlobalId::fromGlobalId(globalId: $args->offsetGet(offset: 'project'))[
                        'id'
                    ];
                }
                if ($args->offsetExists(offset: 'isFuture')) {
                    $filters['isFuture'] = $args->offsetGet(offset: 'isFuture');
                }
                if ($args->offsetExists(offset: 'userType')) {
                    $filters['userType'] = $args->offsetGet(offset: 'userType');
                }
                if ($args->offsetExists(offset: 'author')) {
                    $filters['author'] = $args->offsetGet(offset: 'author');
                }
                if ($args->offsetExists(offset: 'isRegistrable')) {
                    $filters['isRegistrable'] = $args->offsetGet(offset: 'isRegistrable');
                }

                if (
                    $args->offsetExists(offset: 'enabled')
                    && $this->authorizationChecker->isGranted(UserRole::ROLE_ADMIN)
                ) {
                    $filters['enabled'] = $args->offsetGet(offset: 'enabled');
                } else {
                    $filters['enabled'] = true;
                }
                if ($args->offsetExists(offset: 'locale')) {
                    $filters['locale'] = $args->offsetGet(offset: 'locale');
                }
                if ($args->offsetExists(offset: 'search')) {
                    $search = $args->offsetGet(offset: 'search');
                }

                return $this->eventSearch->searchEvents(
                    cursor: $cursor,
                    limit: $limit,
                    terms: $search,
                    providedFilters: $filters,
                    orderBy: $orderBy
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
