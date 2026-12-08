<?php

namespace Capco\AppBundle\GraphQL\Resolver\Requirement;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\DataLoader\Requirement\RequirementAnswerDataLoader;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class RequirementHasBeenAnsweredResolver implements QueryInterface
{
    public function __construct(
        private readonly RequirementViewerValueResolver $valueResolver,
        private readonly RequirementAnswerDataLoader $answerLoader,
        private readonly ParticipantHelper $participantHelper
    ) {}

    public function __invoke(Requirement $requirement, ?ContributorInterface $contributor = null, ?Argument $args = null): bool|Promise
    {
        if ($args) {
            try {
                $contributor = $this->participantHelper->getParticipantByToken($args->offsetGet('token'));
            } catch (ParticipantNotFoundException) {
                return false;
            }
        }

        if (!$contributor instanceof User && !$contributor instanceof Participant) {
            return false;
        }

        if ($requirement->isOptional() && \in_array($requirement->getOptionalSkipKey(), $contributor->getSkippedOptionalRequirements(), true)) {
            return true;
        }

        if (Requirement::CHECKBOX !== $requirement->getType() && $this->valueResolver->__invoke($requirement, $contributor)) {
            return true;
        }

        $key = [$contributor instanceof User ? 'user' : 'participant', $contributor->getId(), $requirement->getId()];

        // An earlier field in the same mutation can have changed the answer.
        return $this->answerLoader->clear($key)->load($key);
    }
}
