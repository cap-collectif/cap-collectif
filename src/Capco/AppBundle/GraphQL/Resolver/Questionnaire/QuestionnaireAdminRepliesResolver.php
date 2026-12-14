<?php

namespace Capco\AppBundle\GraphQL\Resolver\Questionnaire;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\Search\ReplySearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class QuestionnaireAdminRepliesResolver implements QueryInterface
{
    public function __construct(
        private readonly ReplySearch $replySearch,
        private readonly LoggerInterface $logger,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess
    ) {}

    public function __invoke(
        Questionnaire $questionnaire,
        Arg $args,
        ?User $viewer = null,
        ?\ArrayObject $context = null
    ): ConnectionInterface {
        if (!$this->resultsAccess->canViewResults(questionnaire: $questionnaire, context: $context)) {
            return ConnectionBuilder::empty();
        }

        $filtersStatus = $args->offsetGet(offset: 'filterStatus') ?? [];
        $term = $args->offsetGet(offset: 'term') ?? null;
        $orderBy = $args->offsetGet(offset: 'orderBy') ?? null;

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $questionnaire,
            $term,
            $orderBy,
            $filtersStatus
        ) {
            if (!$questionnaire->getStep() || empty($filtersStatus)) {
                return new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: 0);
            }

            try {
                return $this->replySearch->getAdminRepliesByStep(
                    stepId: $questionnaire->getStep()->getId(),
                    filtersStatus: $filtersStatus,
                    limit: $limit,
                    cursor: $cursor,
                    term: $term,
                    orderBy: $orderBy
                );
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'An error occured while retrieving replies.');
            }
        });

        return $paginator->auto(args: $args);
    }

    public function isGranted(Questionnaire $questionnaire, ?\ArrayObject $context = null): bool
    {
        return $this->resultsAccess->canViewResults(questionnaire: $questionnaire, context: $context);
    }
}
