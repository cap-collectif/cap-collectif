<?php

namespace Capco\AppBundle\GraphQL\Resolver\Step;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Search\UserSearch;
use Capco\AppBundle\Service\SelectionStepContributorSearch;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Psr\Log\LoggerInterface;

class StepContributorResolver implements QueryInterface
{
    public function __construct(
        private readonly UserSearch $userSearch,
        private readonly LoggerInterface $logger,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly SelectionStepContributorSearch $selectionStepContributorSearch,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess
    ) {}

    public function __invoke(AbstractStep $step, Arg $args, ?User $viewer = null, ?\ArrayObject $context = null): ConnectionInterface
    {
        if (true !== ($context['disable_acl'] ?? false) && !$step->canDisplay(user: $viewer)) {
            return ConnectionBuilder::empty(extraFields: ['anonymousCount' => 0]);
        }
        if ($step instanceof QuestionnaireStep && !$this->resultsAccess->canViewResults(questionnaire: $step->getQuestionnaire(), context: $context)) {
            $connection = ConnectionBuilder::empty(extraFields: ['anonymousCount' => 0]);
            $connection->setTotalCount(totalCount: $this->userSearch->getContributorByStep(step: $step, limit: 0)->getTotalCount());

            return $connection;
        }

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use ($step) {
            try {
                if ($step instanceof SelectionStep) {
                    return $this->selectionStepContributorSearch->findContributors(
                        step: $step,
                        limit: $limit,
                        cursor: $cursor
                    );
                }

                return $this->userSearch->getContributorByStep(step: $step, limit: $limit, cursor: $cursor);
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

                throw new \RuntimeException(message: 'Find contributors failed.');
            }
        });

        $connection = $paginator->auto(args: $args);
        $connection->{'anonymousCount'} = $this->getAnonymousVote(step: $step);

        return $connection;
    }

    private function getAnonymousVote(AbstractStep $step): int
    {
        if (!$step instanceof CollectStep && !$step instanceof SelectionStep) {
            return 0;
        }

        return $step instanceof CollectStep
            ? $this->proposalCollectVoteRepository->getAnonymousVotesCountByStep(step: $step)
            : $this->proposalSelectionVoteRepository->getAnonymousVotesCountByStep(selectionStep: $step);
    }
}
