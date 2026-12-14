<?php

namespace Capco\AppBundle\GraphQL\Resolver\Consultation;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\OpinionRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class ConsultationViewerOpinionsUnpublishedResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private OpinionRepository $opinionRepo,
        private readonly ConnectionBuilderInterface $builder
    ) {}

    public function __invoke(
        Consultation $consultation,
        Argument $args,
        $viewer
    ): ConnectionInterface {
        $viewer = $this->preventNullableViewer(viewer: $viewer);
        $unpublished = $this->opinionRepo->getUnpublishedByConsultationAndAuthor(
            consultation: $consultation,
            author: $viewer
        );
        $connection = $this->builder->connectionFromArray(array: $unpublished, args: $args);
        $connection->setTotalCount(totalCount: \count(value: $unpublished));

        return $connection;
    }
}
