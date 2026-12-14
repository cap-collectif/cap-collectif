<?php

namespace Capco\AppBundle\GraphQL\Resolver\QuestionChoice;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Search\ResponseSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class QuestionChoiceResponseResolver implements QueryInterface
{
    public function __construct(
        private readonly ResponseSearch $responseSearch,
        private readonly LoggerInterface $logger,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess
    ) {}

    public function __invoke(QuestionChoice $questionChoice, Arg $args, ?User $viewer = null, ?\ArrayObject $context = null): ConnectionInterface
    {
        if (!$this->resultsAccess->canViewQuestionResults(question: $questionChoice->getQuestion(), context: $context)) {
            return ConnectionBuilder::empty();
        }

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $questionChoice
        ) {
            try {
                return $this->responseSearch->getQuestionChoiceResponses(
                    questionChoice: $questionChoice,
                    withNotConfirmedUser: false,
                    limit: $limit,
                    cursor: $cursor
                );
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'Find responses of question choice failed');
            }
        });

        return $paginator->auto(args: $args);
    }
}
