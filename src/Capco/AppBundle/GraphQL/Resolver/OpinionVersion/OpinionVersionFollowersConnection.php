<?php

namespace Capco\AppBundle\GraphQL\Resolver\OpinionVersion;

use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\GraphQL\Traits\ProjectOpinionSubscriptionGuard;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class OpinionVersionFollowersConnection implements QueryInterface
{
    use ProjectOpinionSubscriptionGuard;

    public function __construct(
        private UserRepository $userRepository,
        private LoggerInterface $logger
    ) {}

    public function __invoke(OpinionVersion $opinion, Arg $args): ?ConnectionInterface
    {
        $paginator = new Paginator(fetcher: function ($offset, $limit) use ($opinion, $args) {
            $field = $args->offsetGet(offset: 'orderBy')['field'];
            $direction = $args->offsetGet(offset: 'orderBy')['direction'];
            $orderBy = [$field => $direction];
            $criteria = ['opinionVersion' => $opinion];

            // prevent useless queries.
            if (!$this->versionCanBeFollowed(opinionVersion: $opinion)) {
                return null;
            }

            try {
                $followers = $this->userRepository
                    ->getByCriteriaOrdered(criteria: $criteria, orderBy: $orderBy, limit: $limit, offset: $offset)
                    ->getIterator()
                    ->getArrayCopy()
                ;
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'Find following opinion version by user failed');
            }

            return $followers;
        });

        $totalCount = $this->userRepository->countFollowerForOpinionVersion(opinionVersion: $opinion);

        return $this->versionCanBeFollowed(opinionVersion: $opinion) ? $paginator->auto(args: $args, total: $totalCount) : null;
    }
}
