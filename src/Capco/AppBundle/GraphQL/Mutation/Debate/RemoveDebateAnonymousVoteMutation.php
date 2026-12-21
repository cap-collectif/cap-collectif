<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\DTO\DebateAnonymousParticipationHashData;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Encoder\DebateAnonymousParticipationHashEncoder;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateAnonymousVote;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\Debate\DebateAnonymousArgumentRepository;
use Capco\AppBundle\Repository\Debate\DebateAnonymousVoteRepository;
use Capco\AppBundle\Validator\Constraints\CheckDebateAnonymousParticipationHashConstraint;
use Doctrine\DBAL\Driver\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RemoveDebateAnonymousVoteMutation implements MutationInterface
{
    use MutationTrait;

    final public const UNKNOWN_DEBATE = 'UNKNOWN_DEBATE';
    final public const CLOSED_DEBATE = 'CLOSED_DEBATE';
    final public const INVALID_HASH = 'INVALID_HASH';
    final public const NOT_VOTED = 'NOT_VOTED';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly DebateAnonymousVoteRepository $repository,
        private readonly DebateAnonymousArgumentRepository $argumentRepository,
        private readonly ValidatorInterface $validator,
        private readonly DebateAnonymousParticipationHashEncoder $encoder,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly Indexer $indexer
    ) {}

    public function __invoke(Arg $input): array
    {
        $this->formatInput(input: $input);

        try {
            $debate = $this->checkDebate(debateId: $input->offsetGet(offset: 'debateId'));
            $voteId = $this->removeVote(input: $input, debate: $debate);
            $this->indexer->remove(entityFQN: DebateAnonymousVote::class, identifier: $voteId);
            $argumentId = $this->removeArgumentIfAny(input: $input, debate: $debate);
            if ($argumentId) {
                $this->indexer->remove(entityFQN: DebateAnonymousArgument::class, identifier: $argumentId);
            }
            $this->em->flush();
            $this->indexer->finishBulk();
        } catch (UserError $error) {
            return $this->generateErrorPayload(message: $error->getMessage());
        } catch (DriverException $e) {
            $this->logger->error(
                message: __METHOD__ . ' => ' . $e->getErrorCode() . ' : ' . $e->getMessage()
            );

            throw new \Exception(message: 'Internal error, please try again.');
        }

        return $this->generateSuccessFulPayload(debate: $debate, voteId: $voteId, argumentId: $argumentId);
    }

    /**
     * @return array{debate: Debate, deletedDebateAnonymousVoteId: string, deletedDebateAnonymousArgumentId: null|string, errorCode: null}
     */
    private function generateSuccessFulPayload(
        Debate $debate,
        string $voteId,
        ?string $argumentId = null
    ): array {
        return [
            'debate' => $debate,
            'deletedDebateAnonymousVoteId' => GlobalId::toGlobalId(type: 'DebateAnonymousVote', id: $voteId),
            'deletedDebateAnonymousArgumentId' => $argumentId
                ? GlobalId::toGlobalId(type: 'DebateArgument', id: $argumentId)
                : null,
            'errorCode' => null,
        ];
    }

    /**
     * @return array{debate: null, deletedDebateAnonymousVoteId: null, errorCode: string}
     */
    private function generateErrorPayload(string $message): array
    {
        return [
            'debate' => null,
            'deletedDebateAnonymousVoteId' => null,
            'errorCode' => $message,
        ];
    }

    private function checkDebate(string $debateId): Debate
    {
        $debate = $this->globalIdResolver->resolve(uuidOrGlobalId: $debateId, userOrAnon: null);

        if (!$debate || !$debate instanceof Debate) {
            $this->logger->error(message: 'Unknown argument `debateId`.', context: ['id' => $debateId]);

            throw new UserError(message: self::UNKNOWN_DEBATE);
        }

        if (!$debate->getStep() || !$debate->getStep()->isOpen()) {
            $this->logger->error(message: 'The debate is not open.', context: ['id' => $debateId]);

            throw new UserError(message: self::CLOSED_DEBATE);
        }

        return $debate;
    }

    private function removeVote(Arg $input, Debate $debate): string
    {
        $vote = $this->getVoteFromHashData(hashData: $this->checkAndDecodeHash(hash: $input->offsetGet(offset: 'hash')));
        if ($vote->getDebate() !== $debate) {
            throw new UserError(message: self::INVALID_HASH);
        }
        $this->em->remove($vote);

        return $vote->getId();
    }

    private function removeArgumentIfAny(Arg $input, Debate $debate): ?string
    {
        $hash = $input->offsetGet(offset: 'argumentHash');
        if ($hash) {
            $argument = $this->argumentRepository->findOneByHashData(
                hashData: $this->checkAndDecodeHash(hash: $hash)
            );
            if ($argument->getDebate() !== $debate) {
                throw new UserError(message: self::INVALID_HASH);
            }
            $this->em->remove($argument);

            return $argument->getId();
        }

        return null;
    }

    private function checkAndDecodeHash(string $hash): DebateAnonymousParticipationHashData
    {
        $errors = $this->validator->validate(value: $hash, constraints: [
            new CheckDebateAnonymousParticipationHashConstraint(),
        ]);
        if (\count(value: $errors) > 0) {
            throw new UserError(message: self::INVALID_HASH);
        }

        return $this->encoder->decode(hash: $hash);
    }

    private function getVoteFromHashData(
        DebateAnonymousParticipationHashData $hashData
    ): DebateAnonymousVote {
        $vote = $this->repository->findOneBy(criteria: [
            'token' => $hashData->getToken(),
            'type' => $hashData->getType(),
        ]);
        if (!$vote) {
            throw new UserError(message: self::NOT_VOTED);
        }

        return $vote;
    }
}
