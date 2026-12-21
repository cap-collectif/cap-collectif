<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArgumentVote;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class RemoveDebateArgumentVoteMutation extends AbstractDebateArgumentVoteMutation implements MutationInterface
{
    final public const NOT_VOTED = 'NOT_VOTED';

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        try {
            $debateArgument = $this->getDebateArgument(input: $input, viewer: $viewer);
            $this->checkCanParticipate(debateArgument: $debateArgument);
            $debateArgumentVote = $this->getPreviousVote(debateArgument: $debateArgument, viewer: $viewer);
            $debateArgumentVoteId = GlobalId::toGlobalId(
                type: 'DebateArgumentVote',
                id: $debateArgumentVote->getId()
            );
            self::removePreviousVote(debateArgument: $debateArgument, debateArgumentVote: $debateArgumentVote);
            $this->em->remove($debateArgumentVote);
            $this->em->flush();
            $this->indexer->remove(
                entityFQN: DebateArgumentVote::class,
                identifier: GlobalId::fromGlobalId(globalId: $debateArgumentVoteId)['id']
            );
            $this->indexer->finishBulk();
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        return [
            'debateArgument' => $debateArgument,
            'deletedDebateArgumentVoteId' => $debateArgumentVoteId,
            'errorCode' => null,
        ];
    }

    private function getPreviousVote(
        DebateArgument $debateArgument,
        User $viewer
    ): DebateArgumentVote {
        $debateArgumentVote = $this->repository->getOneByDebateArgumentAndUser(
            debateArgument: $debateArgument,
            user: $viewer
        );
        if (null === $debateArgumentVote) {
            throw new UserError(message: self::NOT_VOTED);
        }

        return $debateArgumentVote;
    }

    private static function removePreviousVote(
        DebateArgument $debateArgument,
        DebateArgumentVote $debateArgumentVote
    ): void {
        $debateArgument->removeVote(vote: $debateArgumentVote);
    }
}
