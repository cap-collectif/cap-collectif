<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class UserEmailResolver implements QueryInterface
{
    public function __invoke(User $user): ?string
    {
        $email = $user->getEmail();

        if (null === $email || '' === $email) {
            return null;
        }

        if (str_starts_with(haystack: (string) $email, needle: 'twitter_')) {
            return null;
        }

        return $email;
    }
}
