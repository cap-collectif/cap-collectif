<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\GraphQL\Resolver\Requirement\StepRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Repository\ArgumentVoteRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class RemoveArgumentVoteMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ArgumentVoteRepository $argumentVoteRepo,
        private readonly ArgumentRepository $argumentRepo,
        private readonly RedisStorageHelper $redisStorageHelper,
        private readonly StepRequirementsResolver $stepRequirementsResolver,
        private readonly Indexer $indexer
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $id = GlobalId::fromGlobalId(globalId: $input->offsetGet(offset: 'argumentId'))['id'];

        /** @var Argument $argument */
        $argument = $this->argumentRepo->find(id: $id);

        $vote = $this->argumentVoteRepo->findOneBy(criteria: ['user' => $viewer, 'argument' => $argument]);

        if (!$vote) {
            throw new UserError(message: 'You have not voted for this argument.');
        }

        $step = $argument->getStep();

        if (
            $step
            && !$this->stepRequirementsResolver->viewerMeetsTheRequirementsResolver(user: $viewer, step: $step)
        ) {
            throw new UserError(message: 'You dont meets all the requirements.');
        }
        $typeName = 'ArgumentVote';
        $deletedVoteId = GlobalId::toGlobalId(type: $typeName, id: $vote->getId());

        $this->indexer->remove(entityFQN: ClassUtils::getClass(object: $vote), identifier: $vote->getId());
        $this->em->remove($vote);
        $this->em->flush();
        $this->indexer->finishBulk();

        $this->redisStorageHelper->recomputeUserCounters(user: $viewer);

        return [
            'deletedVoteId' => $deletedVoteId,
            'contribution' => $argument,
            'viewer' => $viewer,
        ];
    }
}
