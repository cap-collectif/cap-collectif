<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\DebateVoteRepository;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\Driver\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;

class AddDebateVoteMutation implements MutationInterface
{
    use MutationTrait;

    final public const UNKNOWN_DEBATE = 'UNKNOWN_DEBATE';
    final public const CLOSED_DEBATE = 'CLOSED_DEBATE';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly DebateVoteRepository $repository,
        private readonly Indexer $indexer,
        private readonly RequestGuesserInterface $requestGuesser
    ) {}

    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $debateId = $input->offsetGet(offset: 'debateId');
        $debate = $this->globalIdResolver->resolve(uuidOrGlobalId: $debateId, userOrAnon: $viewer);

        if (!$debate || !$debate instanceof Debate) {
            $this->logger->error(message: 'Unknown argument `debateId`.', context: ['id' => $debateId]);

            return $this->generateErrorPayload(message: self::UNKNOWN_DEBATE);
        }

        if (!$debate->viewerCanParticipate(viewer: $viewer)) {
            $this->logger->error(message: 'The debate is not open.', context: ['id' => $debateId]);

            return $this->generateErrorPayload(message: self::CLOSED_DEBATE);
        }

        $type = $input->offsetGet(offset: 'type');
        $debateVote = (new DebateVote())->setDebate(debate: $debate)->setType(type: $type);
        $this->setAuthor(vote: $debateVote, viewer: $viewer);
        self::setOrigin(vote: $debateVote, input: $input);

        $previousVote = $this->repository->getOneByDebateAndUser(debate: $debate, user: $viewer);
        $previousVoteId = null;
        if ($previousVote) {
            $previousVoteId = $previousVote->getId();
            $this->em->remove($previousVote);
            $this->em->flush();
        }
        $this->em->persist($debateVote);

        try {
            $this->em->flush();
            if ($previousVoteId) {
                $this->indexer->remove(entityFQN: DebateVote::class, identifier: $previousVoteId);
            }
            $this->indexer->index(entityFQN: DebateVote::class, identifier: $debateVote->getId());
            $this->indexer->finishBulk();
            $this->indexer->index(entityFQN: User::class, identifier: $viewer->getId());
            $this->indexer->finishBulk();
        } catch (DriverException $e) {
            $this->logger->error(
                message: __METHOD__ . ' => ' . $e->getErrorCode() . ' : ' . $e->getMessage()
            );

            throw new UserError(message: 'Internal error, please try again.');
        }

        return $this->generateSuccessFulPayload(vote: $debateVote, previousVoteId: $previousVoteId);
    }

    /**
     * @return array{debateVote: DebateVote, previousVoteId: null|string, errorCode: null}
     */
    private function generateSuccessFulPayload(DebateVote $vote, ?string $previousVoteId): array
    {
        return [
            'debateVote' => $vote,
            'previousVoteId' => $previousVoteId
                ? GlobalId::toGlobalId(type: 'DebateVote', id: $previousVoteId)
                : null,
            'errorCode' => null,
        ];
    }

    /**
     * @return array{debateVote: null, previousVoteId: null, errorCode: string}
     */
    private function generateErrorPayload(string $message): array
    {
        return ['debateVote' => null, 'previousVoteId' => null, 'errorCode' => $message];
    }

    private function setAuthor(DebateVote $vote, User $viewer): DebateVote
    {
        return $vote
            ->setUser(author: $viewer)
            ->setNavigator($this->requestGuesser->getUserAgent())
            ->setIpAddress($this->requestGuesser->getClientIp())
        ;
    }

    private static function setOrigin(DebateVote $vote, Arg $input): DebateVote
    {
        $widgetOriginURI = $input->offsetGet(offset: 'widgetOriginURI');
        if ($widgetOriginURI) {
            $vote->setWidgetOriginUrl(url: $widgetOriginURI);
        }

        return $vote;
    }
}
