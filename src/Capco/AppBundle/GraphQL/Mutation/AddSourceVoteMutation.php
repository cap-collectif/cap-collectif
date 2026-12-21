<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\SourceVote;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Requirement\StepRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Repository\SourceRepository;
use Capco\AppBundle\Repository\SourceVoteRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class AddSourceVoteMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SourceRepository $sourceRepo,
        private readonly SourceVoteRepository $sourceVoteRepo,
        private readonly RedisStorageHelper $redisStorageHelper,
        private readonly StepRequirementsResolver $stepRequirementsResolver,
        private readonly Indexer $indexer
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $contributionId = GlobalId::fromGlobalId(globalId: $input->offsetGet(offset: 'sourceId'))['id'];
        $source = $this->sourceRepo->find(id: $contributionId);

        if (!$source) {
            throw new UserError(message: 'Unknown source with id: ' . $contributionId);
        }

        if (!$source->canContribute($viewer)) {
            throw new UserError(message: 'Can not vote for : ' . $contributionId);
        }

        $previousVote = $this->sourceVoteRepo->findOneBy(criteria: [
            'user' => $viewer,
            'source' => $source,
        ]);

        if ($previousVote) {
            throw new UserError(message: 'Already voted.');
        }

        $step = $source->getStep();

        if (
            $step
            && !$this->stepRequirementsResolver->viewerMeetsTheRequirementsResolver(user: $viewer, step: $step)
        ) {
            throw new UserError(message: 'You dont meets all the requirements.');
        }

        $vote = (new SourceVote())->setSource(source: $source)->setUser(author: $viewer);

        try {
            $this->em->persist($vote);
            $this->em->flush();
        } catch (DriverException $e) {
            // Updating sources votes count failed
            throw new UserError(message: $e->getMessage());
        }
        $this->redisStorageHelper->recomputeUserCounters(user: $viewer);
        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $vote), identifier: $vote->getId());
        $this->indexer->finishBulk();

        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: 0), node: $vote);

        return [
            'voteEdge' => $edge,
            'viewer' => $viewer,
        ];
    }
}
