<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Security\CanSetOwner;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Error\UserError;

class SettableOwnerResolver
{
    final public const OWNER_NOT_FOUND = 'OWNER_NOT_FOUND';

    public function __construct(
        private readonly GlobalIdResolver $resolver
    ) {}

    public function __invoke(?string $ownerId, User $viewer): Owner
    {
        if ($ownerId) {
            $owner = $this->resolver->resolve(uuidOrGlobalId: $ownerId, userOrAnon: $viewer);
            if ($owner instanceof Owner && CanSetOwner::check(owner: $owner, viewer: $viewer)) {
                return $owner;
            }

            throw new UserError(message: self::OWNER_NOT_FOUND);
        }

        return $viewer;
    }
}
