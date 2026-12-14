<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class UserRepliesResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly ReplyRepository $replyRepository,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess,
        private readonly EntityManagerInterface $entityManager
    ) {}

    public function __invoke(?User $viewer, User $user, ?Argument $args = null, ?\ArrayObject $context = null): ConnectionInterface|Promise
    {
        $args ??= new Argument(rawArguments: ['first' => 0]);
        $this->protectArguments(args: $args);

        $authorized = $this->replyRepository->createQueryBuilder(alias: 'authorizedReply')
            ->select(select: 'authorizedReply.id')
            ->andWhere('authorizedReply.author = :contributor')->setParameter(key: 'contributor', value: $user)
        ;
        $this->resultsAccess->restrictReplyQuery(query: $authorized, alias: 'authorizedReply', viewer: $viewer, context: $context);
        $query = $this->replyRepository->getProfileVisibleByAuthorQueryBuilder(viewer: $viewer, author: $user)
            ->orWhere('reply.id IN (' . $authorized->getDQL() . ')')
            ->distinct()
        ;
        foreach ($authorized->getParameters() as $parameter) {
            $query->setParameter(key: $parameter->getName(), value: $parameter->getValue());
        }
        $filters = $this->entityManager->getFilters();
        $wasEnabled = $filters->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME);
        if ($wasEnabled) {
            $filters->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        try {
            $totalCount = (int) (clone $query)->select(select: 'COUNT(DISTINCT reply.id)')->getQuery()->getSingleScalarResult();
            $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => (clone $query)
                ->orderBy(sort: 'reply.createdAt', order: 'DESC')->addOrderBy(sort: 'reply.id', order: 'ASC')
                ->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit)->getQuery()->getResult());

            return $paginator->auto(args: $args, total: $totalCount);
        } finally {
            if ($wasEnabled) {
                $filters->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }
        }
    }
}
