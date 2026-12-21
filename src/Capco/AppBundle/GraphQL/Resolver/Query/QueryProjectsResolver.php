<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\LogActionDescription;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Enum\ProjectArchiveFilter;
use Capco\AppBundle\Enum\ProjectOrderField;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\QueryAnalyzer;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Search\ProjectSearch;
use Capco\UserBundle\Entity\User;
use GraphQL\Type\Definition\ResolveInfo;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class QueryProjectsResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly ProjectSearch $projectSearch,
        private readonly LoggerInterface $logger,
        private readonly ActionLogger $actionLogger,
        private readonly QueryAnalyzer $queryAnalyzer,
        private readonly LocaleRepository $localeRepository
    ) {}

    public function __invoke(
        Argument $args,
        ?User $viewer,
        RequestStack $request,
        ResolveInfo $resolveInfo
    ): ConnectionInterface {
        $this->actionLogger->logGraphQLQuery(
            user: $viewer,
            args: $args,
            actionType: LogActionType::SHOW,
            description: sprintf('la page %s', LogActionDescription::PROJECTS_LIST)
        );

        $this->protectArguments(args: $args);
        $this->queryAnalyzer->analyseQuery(resolveInfo: $resolveInfo);

        return $this->resolve(args: $args, request: $request, viewer: $viewer);
    }

    public function resolve(
        Argument $args,
        ?RequestStack $request = null,
        ?User $viewer = null
    ): ConnectionInterface {
        try {
            $totalCount = 0;
            $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
                $args,
                $request,
                $viewer,
                &$totalCount
            ) {
                $this->setLocaleId(argument: $args, request: $request);
                $term = $args->offsetExists(offset: 'term') ? $args->offsetGet(offset: 'term') : null;
                $orderBy = $args->offsetExists(offset: 'orderBy')
                    ? $args->offsetGet(offset: 'orderBy')
                    : [
                        'field' => ProjectOrderField::PUBLISHED_AT,
                        'direction' => OrderDirection::DESC,
                    ];
                $onlyPublic = $args->offsetExists(offset: 'onlyPublic')
                    ? $args->offsetGet(offset: 'onlyPublic')
                    : false;

                $results = $this->projectSearch->searchProjects(
                    offset: 0,
                    limit: 1000,
                    orderBy: $orderBy,
                    term: $term,
                    providedFilters: $this->getFilters(args: $args)
                );
                // @TODO: this logic should be done in Elasticsearch not PHP
                // https://github.com/cap-collectif/platform/issues/8616
                $allResults = [];
                // @var Project $project
                if (!$onlyPublic) {
                    foreach ($results['projects'] as $project) {
                        if ($project instanceof Project && $project->canDisplay(user: $viewer)) {
                            $allResults[] = $project;
                        }
                    }
                } else {
                    foreach ($results['projects'] as $project) {
                        if ($project instanceof Project && $project->isPublic()) {
                            $allResults[] = $project;
                        }
                    }
                }
                $totalCount = \count(value: $allResults);

                return \array_slice(array: $allResults, offset: $offset, length: $limit);
            });
            $connection = $paginator->auto(args: $args, total: $totalCount);
            $connection->setTotalCount(totalCount: $totalCount);

            return $connection;
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' ' . $exception->getMessage(), context: [
                'exception' => $exception,
            ]);
        }

        return ConnectionBuilder::empty();
    }

    /**
     * @return array<string, mixed>
     */
    private function getFilters(Argument $args): array
    {
        $filters = [];
        if ($args->offsetExists(offset: 'status') && '' !== $args['status']) {
            $filters['projectStatus'] = $args->offsetGet(offset: 'status');
        }
        if ($args->offsetExists(offset: 'theme') && '' !== $args['theme']) {
            $filters['themes.id'] = $args->offsetGet(offset: 'theme');
        }
        if ($args->offsetExists(offset: 'type') && '' !== $args['type']) {
            $filters['projectType.id'] = $args->offsetGet(offset: 'type');
        }
        if ($args->offsetExists(offset: 'author') && '' !== $args['author']) {
            $filters['authors.id'] = GlobalId::fromGlobalId(globalId: $args->offsetGet(offset: 'author'))['id'];
        }
        if ($args->offsetExists(offset: 'district') && '' !== $args['district']) {
            $filters['districts.district.id'] = GlobalId::fromGlobalId(globalId: $args->offsetGet(offset: 'district'))['id'];
        }
        if ($args->offsetExists(offset: 'withEventOnly') && false !== $args['withEventOnly']) {
            $filters['withEventOnly'] = $args['withEventOnly'];
        }
        if ($args->offsetExists(offset: 'locale') && '' != $args['locale']) {
            $filters['locale'] = $args['locale'];
        }
        if ($args->offsetExists(offset: 'archived') && !empty($args->offsetGet(offset: 'archived'))) {
            $filters['archived'] = ProjectArchiveFilter::ARCHIVED === $args->offsetGet(offset: 'archived');
        }

        return $filters;
    }

    private function setLocaleId(Argument $argument, ?RequestStack $request): void
    {
        $localeCode
            = $argument->offsetGet(offset: 'locale') ?? $request && $request->getCurrentRequest()
                ? $request->getCurrentRequest()->getLocale()
                : null;
        if ($localeCode) {
            $locale = $this->localeRepository->findOneBy(criteria: ['code' => $localeCode]);
            if ($locale && $locale->isEnabled()) {
                $argument->offsetSet(offset: 'locale', value: $locale->getId());
            } else {
                throw new UserError(message: "the locale {$locale} is not enabled");
            }
        }
    }
}
