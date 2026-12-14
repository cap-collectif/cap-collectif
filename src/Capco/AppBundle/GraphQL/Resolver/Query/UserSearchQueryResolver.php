<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Search\UserSearch;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class UserSearchQueryResolver implements QueryInterface
{
    public function __construct(
        private readonly UserSearch $userSearch,
        private readonly ParticipantRepository $participantRepository
    ) {}

    public function __invoke(Argument $args): array
    {
        $onlyUsers = true;

        // Search in Users via Elasticsearch
        $users = $this->userSearch->searchAllUsers(
            terms: $args['displayName'],
            notInIds: $args['notInIds'],
            authorsOfEventOnly: $args['authorsOfEventOnly'],
            onlyUsers: $onlyUsers,
            isMediatorCompliant: $args['isMediatorCompliant']
        );

        // Search in Participants via repository
        $participants = $this->searchParticipants(args: $args);

        // Merge results
        return array_merge($users, $participants);
    }

    /**
     * @return array<Participant>
     */
    private function searchParticipants(Argument $args): array
    {
        $qb = $this->participantRepository->createQueryBuilder(alias: 'p');

        // Filter by displayName (search in username, email, firstname, lastname)
        if ($args['displayName']) {
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->like(x: 'p.username', y: ':term'),
                    $qb->expr()->like(x: 'p.email', y: ':term'),
                    $qb->expr()->like(x: 'p.firstname', y: ':term'),
                    $qb->expr()->like(x: 'p.lastname', y: ':term')
                )
            )->setParameter(key: 'term', value: '%' . $args['displayName'] . '%');
        }

        // Filter by notInIds
        if ($args['notInIds'] && \count(value: $args['notInIds']) > 0) {
            $qb->andWhere($qb->expr()->notIn(x: 'p.id', y: ':notInIds'))
                ->setParameter(key: 'notInIds', value: $args['notInIds'])
            ;
        }

        // Note: authorsOfEventOnly and isMediatorCompliant filters are user-specific
        // and don't apply to participants without a user account
        // If a participant has a user, they will be found through the user search

        return $qb->getQuery()->getResult();
    }
}
