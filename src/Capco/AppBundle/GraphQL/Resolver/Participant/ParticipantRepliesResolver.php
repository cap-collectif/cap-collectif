<?php

namespace Capco\AppBundle\GraphQL\Resolver\Participant;

use Capco\AppBundle\Entity\Participant;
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

class ParticipantRepliesResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private readonly ReplyRepository $replyRepository,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess,
        private readonly EntityManagerInterface $entityManager
    ) {}

    public function __invoke(Participant $participant, ?User $viewer, ?Argument $args = null, ?\ArrayObject $context = null): ConnectionInterface|Promise
    {
        $args ??= new Argument(rawArguments: ['first' => 0]);
        $this->protectArguments(args: $args);

        $query = $this->replyRepository->createQueryBuilder(alias: 'reply')
            ->andWhere('reply.participant = :contributor')->setParameter(key: 'contributor', value: $participant)
        ;
        $this->resultsAccess->restrictReplyQuery(query: $query, alias: 'reply', viewer: $viewer, context: $context);
        $filters = $this->entityManager->getFilters();
        $wasEnabled = $filters->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME);
        if ($wasEnabled) {
            $filters->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        try {
            $totalCount = (int) (clone $query)->select(select: 'COUNT(reply.id)')->getQuery()->getSingleScalarResult();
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
