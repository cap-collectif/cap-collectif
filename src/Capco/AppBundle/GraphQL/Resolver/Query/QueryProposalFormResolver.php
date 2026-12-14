<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Repository\ProposalFormRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class QueryProposalFormResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalFormRepository $repository
    ) {}

    public function __invoke(Argument $argument): array
    {
        $query = $argument->offsetGet(offset: 'query');
        if (!$query) {
            return $this->repository->findAll();
        }

        return $this->repository->searchByTerm(term: $query);
    }
}
