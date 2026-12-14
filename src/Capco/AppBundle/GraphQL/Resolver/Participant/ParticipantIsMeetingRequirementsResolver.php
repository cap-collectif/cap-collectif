<?php

namespace Capco\AppBundle\GraphQL\Resolver\Participant;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerMeetsTheRequirementResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\Collection;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

class ParticipantIsMeetingRequirementsResolver implements QueryInterface
{
    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ViewerMeetsTheRequirementResolver $viewerMeetsTheRequirementResolver,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Participant $participant, Argument $args, ?User $viewer = null): bool
    {
        $stepId = $args->offsetGet(offset: 'stepId');

        $step = $this->getStep(stepId: $stepId);

        $requirements = $this->getRequirements(step: $step, viewer: $viewer);

        $hasRequirements = $requirements->count() > 0;

        if (!$hasRequirements) {
            return true;
        }

        foreach ($requirements as $requirement) {
            if (!$this->viewerMeetsTheRequirementResolver->__invoke(requirement: $requirement, contributor: $participant)) {
                $this->logger->log(level: LogLevel::INFO, message: "Requirement {$requirement->getType()} not met");

                return false;
            }
        }

        return true;
    }

    private function getStep(string $stepId): AbstractStep
    {
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId);

        if (!$step instanceof AbstractStep) {
            throw new \RuntimeException(message: "AbstractStep not found for id : {$stepId}");
        }

        return $step;
    }

    private function getRequirements(AbstractStep $step, ?User $viewer = null): Collection
    {
        $requirements = $step->getRequirements();

        if (!$viewer) {
            return $requirements;
        }

        if ($step->isUserMediator(user: $viewer)) {
            $mediatorOptionnalRequirements = [Requirement::PHONE, Requirement::PHONE_VERIFIED, Requirement::EMAIL_VERIFIED];

            return $requirements->filter(p: fn ($requirement) => !\in_array(needle: $requirement->getType(), haystack: $mediatorOptionnalRequirements));
        }

        return $requirements;
    }
}
