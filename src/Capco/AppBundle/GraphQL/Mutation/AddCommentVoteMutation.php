<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\CommentVote;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Repository\CommentRepository;
use Capco\AppBundle\Repository\CommentVoteRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class AddCommentVoteMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CommentRepository $commentRepo,
        private readonly CommentVoteRepository $commentVoteRepo,
        private readonly RedisStorageHelper $redisStorageHelper,
        private readonly Indexer $indexer
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $contributionId = $input->offsetGet(offset: 'commentId');
        $comment = $this->commentRepo->find(id: GlobalId::fromGlobalId(globalId: $contributionId)['id']);

        if (!$comment) {
            throw new UserError(message: 'Unknown comment with id: ' . $contributionId);
        }

        if (!$comment->canVote()) {
            throw new UserError(message: 'can not vote for : ' . $contributionId);
        }

        $previousVote = $this->commentVoteRepo->findOneBy(criteria: [
            'user' => $viewer,
            'comment' => $comment,
        ]);

        if ($previousVote) {
            throw new UserError(message: 'Already voted.');
        }

        $vote = (new CommentVote())->setComment(comment: $comment)->setUser(author: $viewer);

        try {
            $this->em->persist($vote);
            $this->em->flush();
        } catch (DriverException $e) {
            // Updating comments votes count failed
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
