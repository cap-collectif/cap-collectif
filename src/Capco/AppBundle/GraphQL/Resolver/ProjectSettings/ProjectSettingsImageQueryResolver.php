<?php

namespace Capco\AppBundle\GraphQL\Resolver\ProjectSettings;

use Capco\AppBundle\Entity\SiteImage;
use Capco\AppBundle\Repository\SiteImageRepository;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ProjectSettingsImageQueryResolver implements QueryInterface
{
    public function __construct(private readonly SiteImageRepository $repository) {}

    /**
     * @return SiteImage[]
     */
    public function __invoke(): array
    {
        return array_values(array: array_filter(
            array: $this->repository->findBy(criteria: ['category' => 'pages.projects'], orderBy: ['position' => 'ASC']),
            callback: static fn (object $image): bool => $image instanceof SiteImage
        ));
    }
}
