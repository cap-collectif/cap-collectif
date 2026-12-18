<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Resolver\Step\StepVotesCountResolver;
use Capco\AppBundle\Search\VoteSearch;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Overblog\PromiseAdapter\PromiseAdapterInterface;

class ProjectVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly StepVotesCountResolver $stepVotesCountResolver,
        private readonly VoteSearch $voteSearch,
        protected PromiseAdapterInterface $adapter,
    ) {}

    public function __invoke(Project $project, ?Arg $args = null): ConnectionInterface
    {
        if (!$args) {
            $args = new Arg(rawArguments: ['first' => 0]);
        }

        $totalCount = $this->countProjectVotes(project: $project, anonymous: $args->offsetGet(offset: 'anonymous'));

        return (new Paginator(fetcher: fn (int $offset, int $limit) => []))->auto(
            args: $args,
            total: $totalCount
        );
    }

    public function countProjectVotes(Project $project, ?bool $anonymous = null): int
    {
        if ($project->isExternal()) {
            return $project->getExternalVotesCount() ?? 0;
        }

        $totalCount = 0;

        foreach ($project->getSteps() as $pas) {
            if ($pas->getStep()) {
                $totalCount += $this->countStepVotes(step: $pas->getStep(), anonymous: $anonymous);
            }
        }

        return $totalCount;
    }

    public function countAnonymousProjectVotes(Project $project): Promise
    {
        $counts = [];
        foreach ($project->getSteps() as $projectStep) {
            $step = $projectStep->getStep();
            if ($step instanceof SelectionStep || $step instanceof CollectStep || $step instanceof DebateStep) {
                $counts[] = ($this->stepVotesCountResolver)(step: $step, onlyAccounted: true, anonymous: true);
            }
        }

        return $this->adapter->createAll(promisesOrValues: $counts)->then(array_sum(...));
    }

    public function countStepVotes(AbstractStep $step, ?bool $anonymous): int
    {
        $count = 0;
        if (false === $anonymous || null === $anonymous) {
            if ($step instanceof ConsultationStep) {
                $count = $this->voteSearch->searchConsultationStepVotes(consultationStep: $step, limit: 0)->getTotalCount();
            } elseif (
                $step instanceof SelectionStep
                || $step instanceof CollectStep
                || $step instanceof DebateStep
            ) {
                $promise = $this->stepVotesCountResolver
                    ->__invoke(step: $step, onlyAccounted: true, anonymous: $anonymous)
                    ->then(onFulfilled: function ($value) use (&$count) {
                        $count += $value;
                    })
                ;

                $this->adapter->await(promise: $promise);
            }
        } elseif (true === $anonymous) {
            if (
                $step instanceof SelectionStep
                || $step instanceof CollectStep
                || $step instanceof DebateStep
            ) {
                $promise = $this->stepVotesCountResolver
                    ->__invoke(step: $step, onlyAccounted: true, anonymous: $anonymous)
                    ->then(onFulfilled: function ($value) use (&$count) {
                        $count += $value;
                    })
                ;

                $this->adapter->await(promise: $promise);
            }
        }

        return $count;
    }
}
