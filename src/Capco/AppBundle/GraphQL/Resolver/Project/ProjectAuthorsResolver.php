<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Repository\Organization\OrganizationRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Psr\Log\LoggerInterface;

class ProjectAuthorsResolver implements QueryInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly ProjectRepository $projectRepository,
        private readonly OrganizationRepository $organizationRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Argument $args, ?User $user): array
    {
        try {
            $authorsIds = [];

            foreach ($this->projectRepository->getProjectAuthorsId(viewer: $user) as $key => $item) {
                $authorsIds[$key] = $item['oid'] ?? $item['uid'];
            }

            return $this->getHydratedResults(ids: $authorsIds);
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            throw new \RuntimeException(message: 'Could not find authors');
        }
    }

    private function getHydratedResults(array $ids): array
    {
        // We can't use findById because we would lost the correct order given by ES
        // https://stackoverflow.com/questions/28563738/symfony-2-doctrine-find-by-ordered-array-of-id/28578750

        $users = $this->userRepository->hydrateFromIds(ids: $ids);
        $organizations = $this->organizationRepository->hydrateFromIds(ids: $ids);
        // We have to restore the correct order of ids, because Doctrine has lost it, see:
        // https://stackoverflow.com/questions/28563738/symfony-2-doctrine-find-by-ordered-array-of-id/28578750
        usort(array: $users, callback: fn ($a, $b) => array_search(needle: $a->getId(), haystack: $ids, strict: false) <=> array_search(needle: $b->getId(), haystack: $ids, strict: false));
        usort(array: $organizations, callback: fn ($a, $b) => array_search(needle: $a->getId(), haystack: $ids, strict: false) <=> array_search(needle: $b->getId(), haystack: $ids, strict: false));

        return array_merge($users, $organizations);
    }
}
