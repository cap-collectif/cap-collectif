<?php

namespace Capco\AppBundle\GraphQL\Resolver\Argumentable;

use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Model\Argumentable;
use Capco\AppBundle\Repository\ArgumentRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class ArgumentableViewerArgumentsUnpublishedResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private ArgumentRepository $argumentRepository,
        private readonly ConnectionBuilderInterface $builder
    ) {}

    public function __invoke(
        Argumentable $argumentable,
        Argument $args,
        $viewer
    ): ConnectionInterface {
        $viewer = $this->preventNullableViewer(viewer: $viewer);

        $type = $args->offsetGet(offset: 'type');

        $unpublishedArguments = $this->argumentRepository->getUnpublishedByContributionAndTypeAndAuthor(
            contribution: $argumentable,
            type: $type,
            author: $viewer
        );

        $connection = $this->builder->connectionFromArray(array: $unpublishedArguments, args: $args);
        $connection->setTotalCount(totalCount: \count(value: $unpublishedArguments));

        return $connection;
    }
}
