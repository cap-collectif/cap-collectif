<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Enum\ProposalFormObjectType;
use Capco\AppBundle\GraphQL\Resolver\User\ContributorNameResolver;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionBuilder;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class ProjectPublicProposalTrashResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly ContributorNameResolver $contributorNameResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {}

    public function __invoke(Project $project, Argument $args, ?User $viewer = null): ConnectionInterface
    {
        $connectionBuilder = new ConnectionBuilder();
        if (!$project->viewerCanSee(viewer: $viewer)) {
            $connection = $connectionBuilder->connectionFromArray(data: [], args: $args);
            $connection->setTotalCount(totalCount: 0);

            return $connection;
        }
        $includePrivate = null !== $viewer && $this->authorizationChecker->isGranted(attribute: ProjectVoter::EDIT, subject: $project);
        $query = $this->proposals->getPublicTrashQueryBuilder(project: $project, includePrivate: $includePrivate);
        $total = (int) (clone $query)->select(select: 'COUNT(p.id)')->getQuery()->getSingleScalarResult();
        $after = $args->offsetGet(offset: 'after');
        $offset = $after ? max(0, $connectionBuilder->getOffsetWithDefault(cursor: $after, defaultOffset: -1) + 1) : 0;
        $first = min(100, max(0, $args->offsetGet(offset: 'first') ?? 20));
        $args = new Argument(rawArguments: [...$args->getArrayCopy(), 'first' => $first]);
        $rows = [];
        if ($first > 0) {
            $items = $query
                ->addSelect('trashAuthor', 'trashParticipant', 'form', 'collectStep', 'projectStep')
                ->addSelect(select: 'COALESCE(p.publishedAt, p.createdAt) AS HIDDEN trashOrderDate')
                ->orderBy(sort: 'trashOrderDate', order: 'DESC')
                ->addOrderBy(sort: 'p.id', order: 'ASC')
                ->setFirstResult(firstResult: $offset)
                ->setMaxResults(maxResults: $first)
                ->getQuery()
                ->getResult()
            ;
            $this->prefetchPrivateSelections(proposals: $items, includePrivate: $includePrivate);
            foreach ($items as $proposal) {
                $rows[] = $this->project(proposal: $proposal, viewer: $viewer);
            }
        }

        return $this->connectionFromRows(rows: $rows, args: $args, offset: $offset, total: $total);
    }

    /** @param list<Proposal> $proposals */
    public function prefetchPrivateSelections(array $proposals, bool $includePrivate): void
    {
        if ($includePrivate) {
            return;
        }

        $privateVisible = array_values(array: array_filter(
            array: $proposals,
            callback: static fn (Proposal $proposal): bool => Trashable::STATUS_VISIBLE === $proposal->getTrashedStatus()
                && $proposal->isPrivate()
        ));
        if ($privateVisible) {
            $this->proposals->prefetchTrashSelections(proposals: $privateVisible);
        }
    }

    /** @param list<array<string, mixed>> $rows */
    public function connectionFromRows(array $rows, Argument $args, int $offset, int $total): ConnectionInterface
    {
        $first = min(100, max(0, $args->offsetGet(offset: 'first') ?? 20));
        $args = new Argument(rawArguments: [...$args->getArrayCopy(), 'first' => $first]);
        $connection = (new ConnectionBuilder())->connectionFromArraySlice(arraySlice: $rows, args: $args, meta: [
            'sliceStart' => $offset,
            'arrayLength' => $total,
        ]);
        $connection->setTotalCount(totalCount: $total);

        return $connection;
    }

    /** @return array{hidden: bool, isOpinion: bool, visibleProposal: ?Proposal, authorName: ?string, date: \DateTimeInterface, reason: ?string} */
    public function project(Proposal $proposal, ?User $viewer = null): array
    {
        $hidden = Trashable::STATUS_VISIBLE !== $proposal->getTrashedStatus()
            || !$proposal->viewerCanSee(viewer: $viewer);

        return [
            'hidden' => $hidden,
            'isOpinion' => ProposalFormObjectType::OPINION === $proposal->getProposalForm()->getObjectType(),
            'visibleProposal' => $hidden ? null : $proposal,
            'authorName' => $this->contributorNameResolver->resolveUsername(contributor: $proposal->getAuthor()),
            'date' => $proposal->getPublishedAt() ?? $proposal->getCreatedAt(),
            'reason' => $proposal->getTrashedReason(),
        ];
    }
}
