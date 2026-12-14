<?php

namespace Capco\AppBundle\GraphQL\Resolver\Consultation;

use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Repository\ConsultationRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class OrganizationConsultationsResolver implements QueryInterface
{
    public function __construct(
        private readonly ConsultationRepository $consultationRepository
    ) {}

    public function __invoke(Owner $owner, Argument $args): ConnectionInterface
    {
        $query = $args->offsetGet(offset: 'query');

        $options = [
            'query' => $query,
        ];

        $paginator = new Paginator(
            fetcher: fn (int $offset, int $limit) => $this->consultationRepository->getByOwner(owner: $owner, offset: $offset, limit: $limit, options: $options)
        );

        return $paginator->auto(args: $args, total: $this->consultationRepository->countByOwner(owner: $owner, options: $options));
    }
}
