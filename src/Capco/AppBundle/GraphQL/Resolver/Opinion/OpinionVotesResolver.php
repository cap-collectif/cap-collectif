<?php

namespace Capco\AppBundle\GraphQL\Resolver\Opinion;

use Capco\AppBundle\Entity\Interfaces\OpinionContributionInterface;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Enum\OpinionOrderField;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Repository\OpinionVersionVoteRepository;
use Capco\AppBundle\Repository\OpinionVoteRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class OpinionVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly OpinionVoteRepository $opinionVoteRepository,
        private readonly OpinionVersionVoteRepository $versionVoteRepository
    ) {}

    public function __invoke(
        OpinionContributionInterface $contribution,
        ?Argument $args = null
    ): Connection {
        if (!$args) {
            $args = new Argument(rawArguments: [
                'first' => 0,
                'orderBy' => [
                    'field' => OpinionOrderField::PUBLISHED_AT,
                    'direction' => OrderDirection::DESC,
                ],
            ]);
        }

        $field = $args->offsetGet(offset: 'orderBy')['field'];
        $direction = $args->offsetGet(offset: 'orderBy')['direction'];

        $repo = $this->opinionVoteRepository;
        if ($contribution instanceof OpinionVersion) {
            $repo = $this->versionVoteRepository;
        }

        if ($args->offsetExists(offset: 'value')) {
            $value = $args->offsetGet(offset: 'value');
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $repo
                ->getByContributionAndValue(
                    votable: $contribution,
                    value: $value,
                    limit: $limit,
                    first: $offset,
                    field: $field,
                    direction: $direction
                )
                ->getIterator()
                ->getArrayCopy());
            $totalCount = $repo->countByContributionAndValue(votable: $contribution, value: $value);

            return $paginator->auto(args: $args, total: $totalCount);
        }

        $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $repo
            ->getByContribution(votable: $contribution, limit: $limit, first: $offset, field: $field, direction: $direction)
            ->getIterator()
            ->getArrayCopy());
        $totalCount = $repo->countByContribution(votable: $contribution);

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
