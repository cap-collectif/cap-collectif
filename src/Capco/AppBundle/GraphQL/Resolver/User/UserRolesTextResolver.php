<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Enum\UserRole;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class UserRolesTextResolver implements QueryInterface
{
    public function __invoke(User $user, $viewer, \ArrayObject $context): ?string
    {
        if ($context->offsetExists(key: 'disable_acl') && true === $context->offsetGet(key: 'disable_acl')) {
            return $this->resolve(user: $user);
        }

        if ($viewer instanceof User && ($user === $viewer || $viewer->isAdmin())) {
            return $this->resolve(user: $user);
        }

        return null;
    }

    public function resolve(User $user): string
    {
        return $this->formatRoles(roles: $user->getRoles());
    }

    /** @param string[] $roles */
    public function formatRoles(array $roles): string
    {
        $convertedRoles = [];

        foreach ($roles as $key => $role) {
            $convertedRoles[$key] = str_replace(
                search: [
                    UserRole::ROLE_USER,
                    UserRole::ROLE_ADMIN,
                    UserRole::ROLE_PROJECT_ADMIN,
                    UserRole::ROLE_SUPER_ADMIN,
                    UserRole::ROLE_MEDIATOR,
                ],
                replace: ['Utilisateur', 'Administrateur', 'Créateur de projet', 'Super Admin', 'Mediateur'],
                subject: $role
            );
        }

        sort(array: $convertedRoles);

        return implode(separator: '|', array: $convertedRoles);
    }
}
