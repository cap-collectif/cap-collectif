<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\UserConnectionRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserWarning;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class UserConnectionResolver implements QueryInterface
{
    use ResolverTrait;

    protected $userConnectionRepository;

    public function __construct(UserConnectionRepository $connectionRepository)
    {
        $this->userConnectionRepository = $connectionRepository;
    }

    public function __invoke(User $user, Argument $args, $viewer, ?\ArrayObject $context)
    {
        $userId = $user->getId();
        $email = $args->offsetGet(offset: 'email');
        $aclDisabled
            = $context
            && $context->offsetExists(key: 'disable_acl')
            && true === $context->offsetGet(key: 'disable_acl');

        if (!$aclDisabled) {
            $this->preventNullableViewer(viewer: $viewer);
        }

        if (
            !$aclDisabled
            && !$viewer->isAdmin()
            && ((null !== $userId && $userId !== $viewer->getId())
                || (null !== $email && $email !== $viewer->getEmail()))
        ) {
            throw new UserWarning(message: 'Cannot call this resolver with this user.');
        }

        if (null !== $email) {
            $successfulOnly = true === $args->offsetGet(offset: 'success');
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $this->userConnectionRepository->findAttemptByEmail(
                $email,
                $offset,
                $limit,
                $successfulOnly,
                false
            ));

            $totalCount = $this->userConnectionRepository->countAttemptByEmail(
                $email,
                $successfulOnly,
                false
            );
        } else {
            $paginator = new Paginator(fetcher: fn () => $this->userConnectionRepository->findByUserId($userId));

            $totalCount = $this->userConnectionRepository->countByUserId($userId);
        }

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
