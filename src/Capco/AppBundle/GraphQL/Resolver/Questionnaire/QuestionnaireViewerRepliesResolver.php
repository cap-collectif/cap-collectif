<?php

namespace Capco\AppBundle\GraphQL\Resolver\Questionnaire;

use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ReplyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class QuestionnaireViewerRepliesResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private ReplyRepository $replyRepo,
        private LoggerInterface $logger,
        private EntityManagerInterface $em
    ) {}

    public function __invoke(
        Questionnaire $questionnaire,
        $viewer,
        Argument $args
    ): ConnectionInterface {
        $viewer = $this->preventNullableViewer(viewer: $viewer);
        $totalCount = 0;

        if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
            $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }

        $paginator = new Paginator(fetcher: function (int $limit, int $offset) use (
            $questionnaire,
            $viewer,
            &$totalCount
        ) {
            try {
                $replies = $this->replyRepo->getForUserAndQuestionnaire(
                    questionnaire: $questionnaire,
                    user: $viewer,
                    excludePrivate: $limit,
                    limit: $offset
                );
                $totalCount = $replies->count();

                return $replies->getValues();
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'Could not find replies.');
            }
        });

        $connection = $paginator->auto(args: $args, total: $totalCount);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }
}
