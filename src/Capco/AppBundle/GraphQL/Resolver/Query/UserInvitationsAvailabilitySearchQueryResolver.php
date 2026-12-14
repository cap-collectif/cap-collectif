<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\Repository\UserInviteRepository;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class UserInvitationsAvailabilitySearchQueryResolver implements QueryInterface
{
    public function __construct(
        private readonly ConnectionBuilderInterface $builder,
        private readonly UserRepository $userRepository,
        private readonly UserInviteRepository $userInviteRepository
    ) {}

    public function __invoke(Argument $args): ConnectionInterface
    {
        $emails = $args->offsetGet(offset: 'emails');
        $existingUsers = $this->userRepository->findBy(criteria: ['email' => $emails]);
        $nonAvailableUsersEmails = [];

        foreach ($existingUsers as $key => $user) {
            $nonAvailableUsersEmails[$key] = $user->getEmail();
        }
        $existingInvitations = $this->userInviteRepository->findBy(criteria: ['email' => $emails]);
        $nonAvailableInvitationEmails = [];

        foreach ($existingInvitations as $key => $userInvite) {
            $nonAvailableInvitationEmails[$key] = $userInvite->getEmail();
        }

        $payload = [];

        foreach ($emails as $email) {
            if (\in_array(needle: $email, haystack: $nonAvailableUsersEmails, strict: true)) {
                $payload[] = [
                    'email' => $email,
                    'availableForUser' => false,
                    'availableForInvitation' => false,
                ];

                continue;
            }

            foreach ($existingInvitations as $existingInvitation) {
                $isExpired = $existingInvitation->hasExpired();
                if ($existingInvitation->getEmail() === $email) {
                    $payload[] = [
                        'email' => $email,
                        'availableForUser' => true,
                        'availableForInvitation' => $isExpired,
                    ];
                }
            }
        }

        $connection = $this->builder->connectionFromArray(array: $payload);
        $connection->setTotalCount(totalCount: \count(value: $payload));

        return $connection;
    }
}
