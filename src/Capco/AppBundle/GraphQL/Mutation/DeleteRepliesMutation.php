<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\ReplyVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class DeleteRepliesMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly Indexer $indexer,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args, User $viewer): array
    {
        $this->formatInput(input: $args);
        $replyGlobalIds = $args->offsetGet(offset: 'replyIds');

        $deletedIds = [];
        $replyIdsToRemoveFromIndex = [];
        $userIdsToReIndex = [];
        $participantIdsToReIndex = [];
        foreach ($replyGlobalIds as $replyGlobalId) {
            $reply = $this->globalIdResolver->resolve(uuidOrGlobalId: $replyGlobalId, userOrAnon: $viewer);

            if (!$reply instanceof Reply) {
                $this->logger->error(message: sprintf('Unknown reply with id : %s, are you passing other objects ?', $replyGlobalId));

                continue;
            }

            // saving some data before removing the entity from doctrine
            $replyId = $reply->getId();
            $replyIdsToRemoveFromIndex[] = $replyId;

            $author = $reply->getAuthor();
            if ($author instanceof User) {
                $userIdsToReIndex[] = $author->getId();
            }

            $participant = $reply->getParticipant();
            if ($participant instanceof Participant) {
                $participantIdsToReIndex[] = $participant->getId();
            }

            try {
                $this->em->remove($reply);
            } catch (\Throwable $e) {
                $this->logger->error(message: sprintf('Error while removing reply (id: %s): %s', $replyId, $e->getMessage()));
            }

            $deletedIds[] = $replyGlobalId;
        }

        $this->em->flush();

        // we have to finishBulk the replies deletion before re-indexing the users otherwise it won't work
        foreach ($replyIdsToRemoveFromIndex as $replyId) {
            try {
                $this->indexer->remove(entityFQN: Reply::class, identifier: $replyId);
            } catch (\Throwable $e) {
                $this->logger->error(message: sprintf('Error while removing reply (id: %s) from index: %s', $replyId, $e->getMessage()));
            }
        }
        $this->indexer->finishBulk();

        foreach ($userIdsToReIndex as $userId) {
            try {
                $this->indexer->index(entityFQN: User::class, identifier: $userId);
            } catch (\Throwable $e) {
                $this->logger->error(message: sprintf('Error while re-indexing user (id: %s): %s', $userId, $e->getMessage()));
            }
        }

        foreach ($participantIdsToReIndex as $participantId) {
            try {
                $this->indexer->index(entityFQN: Participant::class, identifier: $participantId);
            } catch (\Throwable $e) {
                $this->logger->error(message: sprintf('Error while re-indexing participant (id: %s): %s', $participantId, $e->getMessage()));
            }
        }
        $this->indexer->finishBulk();

        return ['replyIds' => $deletedIds];
    }

    public function isGranted(array $replyIds, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }
        foreach ($replyIds as $replyId) {
            $reply = $this->globalIdResolver->resolve(uuidOrGlobalId: $replyId, userOrAnon: $viewer);
            if (!$reply) {
                return false;
            }
            if (!$this->authorizationChecker->isGranted(ReplyVoter::DELETE_REPLY, $reply)) {
                return false;
            }
        }

        return true;
    }
}
