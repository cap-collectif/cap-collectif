<?php

namespace Capco\AppBundle\GraphQL\Resolver\HomePageProjectsSectionConfiguration;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Repository\ProjectRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class HomePageProjectsSectionConfigurationProjectsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProjectRepository $projectRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Section $section): ConnectionInterface
    {
        $totalCount = $section->getSectionProjects()->count();

        $args = new Argument(rawArguments: [
            'first' => $totalCount,
        ]);

        $paginator = new Paginator(fetcher: function () use ($section) {
            try {
                $arguments = $section
                    ->getSectionProjects()
                    ->map(func: fn ($sectionProject) => $sectionProject->getProject())
                    ->toArray()
                ;
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \Error(message: 'Error during fetching projects of ' . $section->getTitle());
            }

            return $arguments;
        });

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
