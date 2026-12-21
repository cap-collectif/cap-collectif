<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgumentVote;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArgumentVote;
use Capco\AppBundle\Entity\Interfaces\DebateArgumentInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class AddDebateArgumentVoteMutation extends AbstractDebateArgumentVoteMutation implements MutationInterface
{
    final public const ALREADY_VOTED = 'ALREADY_VOTED';

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        try {
            $debateArgument = $this->getDebateArgument(input: $input, viewer: $viewer);
            $this->checkCanParticipate(debateArgument: $debateArgument);
            $this->checkNoPreviousVote(debateArgument: $debateArgument, viewer: $viewer);
            $debateArgumentVote = self::createNewVote(debateArgument: $debateArgument, viewer: $viewer);
            self::setOrigin(vote: $debateArgumentVote, input: $input);
            $this->em->persist($debateArgumentVote);

            try {
                $this->em->flush();
                $this->indexer->index(
                    entityFQN: $debateArgumentVote::class,
                    identifier: $debateArgumentVote->getId()
                );
                $this->indexer->finishBulk();
            } catch (UniqueConstraintViolationException) {
                return [
                    'errorCode' => self::ALREADY_VOTED,
                    'debateArgument' => null,
                    'debateArgumentVote' => null,
                ];
            }
        } catch (UserError $error) {
            return [
                'errorCode' => $error->getMessage(),
                'debateArgument' => null,
                'debateArgumentVote' => null,
            ];
        }

        return [
            'debateArgument' => $debateArgument,
            'debateArgumentVote' => $debateArgumentVote,
            'errorCode' => null,
        ];
    }

    private function checkNoPreviousVote(
        DebateArgumentInterface $debateArgument,
        User $viewer
    ): void {
        $repo
            = $debateArgument instanceof DebateArgument
                ? $this->repository
                : $this->anonymousRepository;
        if (null !== $repo->getOneByDebateArgumentAndUser(debateArgument: $debateArgument, user: $viewer)) {
            throw new UserError(message: self::ALREADY_VOTED);
        }
    }

    private static function createNewVote(
        DebateArgumentInterface $debateArgument,
        User $viewer
    ): AbstractVote {
        $vote
            = $debateArgument instanceof DebateArgument
                ? new DebateArgumentVote()
                : new DebateAnonymousArgumentVote();
        $vote->setDebateArgument(debateArgument: $debateArgument);
        $vote->setUser(author: $viewer);
        $debateArgument->addVote(vote: $vote);

        return $vote;
    }

    private static function setOrigin(AbstractVote $vote, Arg $input): AbstractVote
    {
        $widgetOriginURI = $input->offsetGet(offset: 'widgetOriginURI');
        if ($widgetOriginURI) {
            $vote->setWidgetOriginUrl($widgetOriginURI);
        }

        return $vote;
    }
}
