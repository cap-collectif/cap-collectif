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

class QuestionnaireRepliesResolver implements QueryInterface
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
        if (!$questionnaire->canDisplay(user: $viewer)) {
            return ConnectionBuilder::empty();
        }

        if (!$this->resultsAccess->canViewResults(questionnaire: $questionnaire, context: $context)) {
            $connection = ConnectionBuilder::empty();
            $connection->setTotalCount(totalCount: $questionnaire->getStep()
                ? $this->replySearch->getRepliesByStep(stepId: $questionnaire->getStep()->getId(), filters: ['published' => true, 'draft' => false], limit: 0, cursor: null)->getTotalCount()
                : 0);

            return $connection;
        }

        $includeUnpublished = false;
        $includeDraft = false;
        $filters = [
            'published' => !$includeUnpublished,
            'draft' => $includeDraft,
        ];

        if (
            $viewer
            && $args->offsetExists(offset: 'includeUnpublished')
            && true === $args->offsetGet(offset: 'includeUnpublished')
        ) {
            unset($filters['published']);
        }

        if (
            $viewer
            && $args->offsetExists(offset: 'includeDraft')
            && true === $args->offsetGet(offset: 'includeDraft')
        ) {
            unset($filters['draft']);
        }

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $questionnaire,
            $filters
        ) {
            if (!$questionnaire->getStep()) {
                return new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: 0);
            }

            try {
                return $this->replySearch->getRepliesByStep(
                    stepId: $questionnaire->getStep()->getId(),
                    filters: $filters,
                    limit: $limit,
                    cursor: $cursor
                );
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'An error occured while retrieving replies.');
            }
        });

        return $paginator->auto(args: $args);
    }
}
