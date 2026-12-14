<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Repository\MediaRepository;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class MediaQueryResolver implements QueryInterface
{
    public function __construct(
        private readonly MediaRepository $mediaRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Arg $args): ConnectionInterface
    {
        $showProfilePictures = $args->offsetGet(offset: 'showProfilePictures');
        $term = $args->offsetGet(offset: 'term');

        $totalCount = $this->mediaRepository->countAllWithoutCategory(term: $term, showProfilePictures: $showProfilePictures);
        $paginator = new Paginator(fetcher: function (int $offset, int $limit) use ($term, $showProfilePictures) {
            try {
                return $this->mediaRepository
                    ->getWithoutCategoryPaginated(offset: $offset, limit: $limit, term: $term, showProfilePictures: $showProfilePictures)
                    ->getIterator()
                    ->getArrayCopy()
                ;
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'No media found.');
            }
        });

        $connection = $paginator->auto(args: $args, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
