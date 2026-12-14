<?php

namespace Capco\AppBundle\Manager;

use Capco\AppBundle\Entity\ActionToken;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\AppBundle\Entity\Debate\DebateVoteToken;
use Capco\AppBundle\Enum\ForOrAgainstType;
use Capco\AppBundle\Repository\ActionTokenRepository;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class TokenManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ActionTokenRepository $repository,
        private readonly LoggerInterface $logger,
        private readonly RequestGuesserInterface $requestGuesser
    ) {}

    public function consumeVoteToken(DebateVoteToken $voteToken, string $value): DebateVote
    {
        $this->checkValue(value: $value);
        $this->checkUserHasNotVoted(voteToken: $voteToken);
        $debateVote = $this->createDebateVote(voteToken: $voteToken, value: $value);
        $voteToken->setConsumptionDate(consumptionDate: new \DateTime());
        $this->em->flush();

        return $debateVote;
    }

    public function getOrCreateActionToken(User $user, string $action): ActionToken
    {
        $token = $this->repository->getUserActionToken(user: $user, action: $action);
        if ($token) {
            if ($token->getConsumptionDate()) {
                $token->setConsumptionDate(consumptionDate: null);
                $this->em->flush();
            }

            return $token;
        }

        return $this->createActionToken(user: $user, action: $action);
    }

    public function consumeActionToken(ActionToken $actionToken): string
    {
        if (ActionToken::UNSUBSCRIBE === $actionToken->getAction()) {
            $this->consumeUnsubscribeToken(actionToken: $actionToken);

            return 'unsubscribe.success';
        }

        throw new \RuntimeException(message: 'invalid action ' . $actionToken->getAction());
    }

    private function consumeUnsubscribeToken(ActionToken $actionToken): void
    {
        if ($actionToken->getUser()->isConsentInternalCommunication()) {
            $actionToken->getUser()->setConsentInternalCommunication(consentInternalCommunication: false);
            $actionToken->setConsumptionDate(consumptionDate: new \DateTime());
            $this->em->flush();
        }
    }

    private function createDebateVote(DebateVoteToken $voteToken, string $value): DebateVote
    {
        $vote = (new DebateVote())
            ->setType(type: $value)
            ->setPublishedAt(publishedAt: new \DateTime())
            ->setUser(author: $voteToken->getUser())
            ->setCreatedAt(createdAt: new \DateTime())
            ->setDebate($voteToken->getDebate())
            ->setNavigator($this->requestGuesser->getUserAgent())
            ->setIpAddress($this->requestGuesser->getClientIp())
            ->setMailOrigin()
        ;
        $this->em->persist($vote);

        return $vote;
    }

    private function checkValue(string $value): void
    {
        if (!ForOrAgainstType::isValid(value: $value)) {
            $this->logger->info(message: "invalid value {$value} used to vote on debate");

            throw new \RuntimeException(message: "invalid value {$value}");
        }
    }

    private function checkUserHasNotVoted(DebateVoteToken $voteToken): void
    {
        foreach ($voteToken->getUser()->getVotes() as $vote) {
            if ($vote instanceof DebateVote && $vote->getDebate() === $voteToken->getDebate()) {
                $this->logger->info(
                    message: $voteToken->getUser()->getUsername()
                        . ' has already voted on debate '
                        . $voteToken
                            ->getDebate()
                            ->getStep()
                            ->getTitle()
                );

                throw new \RuntimeException(message: 'global.already_voted');
            }
        }
    }

    private function createActionToken(User $user, string $action): ActionToken
    {
        $token = new ActionToken(user: $user, action: $action);
        $this->em->persist($token);
        $this->em->flush();

        return $token;
    }
}
