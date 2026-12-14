<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Entity\User;
use GraphQL\Type\Definition\ResolveInfo;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Symfony\Component\Security\Core\User\UserInterface;

class UserProposalsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalRepository $proposalRepository
    ) {}

    public function __invoke(
        $viewer,
        User $user,
        ?Argument $args = null,
        ?\ArrayObject $context = null,
        ?ResolveInfo $resolveInfo = null
    ): Connection {
        if (!$args) {
            $args = new Argument(rawArguments: ['first' => 0]);
        }

        $aclDisabled
            = $context
            && $context->offsetExists(key: 'disable_acl')
            && true === $context->offsetGet(key: 'disable_acl');
        $validViewer = $viewer instanceof UserInterface;

        // Sometimes we only use `totalCount` and we don't need to fetch edges.
        $needEdges = $resolveInfo ? isset($resolveInfo->getFieldSelection()['edges']) : false;

        if ($aclDisabled) {
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $needEdges
                ? $this->proposalRepository->getByUser(user: $user, limit: $limit, offset: $offset)
                : []);
            $totalCount = $this->proposalRepository->countByUser(user: $user);
        } elseif ($validViewer && $user) {
            /** @var User $viewer */
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $this->proposalRepository->getProposalsByAuthorViewerCanSee(
                viewer: $viewer,
                user: $user,
                limit: $limit,
                offset: $offset
            ));
            $totalCount = $this->proposalRepository->countProposalsByAuthorViewerCanSee(
                viewer: $viewer,
                user: $user
            );
        } else {
            /** @var User $viewer */
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => $this->proposalRepository->getPublicProposalsByAuthor(
                author: $user,
                limit: $limit,
                offset: $offset
            ));
            $totalCount = $this->proposalRepository->countPublicProposalsByAuthor(author: $user);
        }

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
