<?php

namespace Capco\AppBundle\GraphQL\Resolver\Traits;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserWarning;

trait ResolverTrait
{
    private function protectArguments(Argument $args): void
    {
        if ($args->offsetExists(offset: 'first')) {
            if ($args->offsetGet(offset: 'first') > 100) {
                $args->offsetSet(offset: 'first', value: 100);
            }
        }
        if ($args->offsetExists(offset: 'last')) {
            if ($args->offsetGet(offset: 'last') > 100) {
                $args->offsetSet(offset: 'last', value: 100);
            }
        }
    }

    private function preventNullableViewer(mixed $viewer): ContributorInterface
    {
        if (!$viewer) {
            throw new UserWarning(message: 'Cannot call this resolver with a nullable viewer.');
        }

        if (\is_string(value: $viewer)) {
            throw new UserWarning(message: 'Cannot call this resolver with anonymous user.');
        }

        return $viewer;
    }

    private function isACLDisabled(?\ArrayObject $context = null): bool
    {
        $skipVerification
            = $context
            && $context->offsetExists(key: 'disable_acl')
            && true === $context->offsetGet(key: 'disable_acl');

        if ($skipVerification) {
            return true;
        }

        return false;
    }

    private function isAdminOrAuthorized(?\ArrayObject $context = null, mixed $viewer = null): bool
    {
        return ($viewer instanceof User && $viewer->isAdmin())
            || ($context
                && $context->offsetExists(key: 'disable_acl')
                && true === $context->offsetGet(key: 'disable_acl'));
    }
}
