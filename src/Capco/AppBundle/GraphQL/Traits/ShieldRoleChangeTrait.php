<?php

namespace Capco\AppBundle\GraphQL\Traits;

use Capco\AppBundle\Enum\UserRole;
use Capco\UserBundle\Entity\User;
use GraphQL\Error\UserError;

trait ShieldRoleChangeTrait
{
    /** @param array{roles?: null|list<null|string>, ...} $input */
    private function checkShieldRoleChange(User $user, array $input, bool $controlsEnabled): void
    {
        if ($controlsEnabled || !\array_key_exists(key: 'roles', array: $input)) {
            return;
        }

        $role = UserRole::ROLE_SHIELD_AUTHORIZED_USER;
        if ($user->hasRole(role: $role) !== \in_array(needle: $role, haystack: $input['roles'] ?? [], strict: true)) {
            throw new UserError(message: 'The authorized-user shield role is disabled.');
        }
    }
}
