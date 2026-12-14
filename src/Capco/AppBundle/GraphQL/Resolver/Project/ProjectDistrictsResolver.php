<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Repository\ProjectDistrictPositionerRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class ProjectDistrictsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProjectDistrictPositionerRepository $positionerRepository
    ) {}

    public function __invoke(Project $project, Argument $args): ConnectionInterface
    {
        $totalCount = $this->positionerRepository->count(criteria: ['project' => $project]);
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use ($project) {
            $districts = [];
            $positioners = $this->positionerRepository->findBy(
                criteria: ['project' => $project->getId()],
                orderBy: ['position' => 'ASC'],
                limit: $limit,
                offset: $offset
            );
            foreach ($positioners as $positioner) {
                $districts[] = $positioner->getDistrict();
            }

            return $districts;
        });

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
