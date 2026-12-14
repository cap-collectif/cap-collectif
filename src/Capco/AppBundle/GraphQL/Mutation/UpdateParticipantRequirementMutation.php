<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\ParticipantRequirement;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\RequirementViewerValueResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Capco\AppBundle\Service\ParticipantHelper;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Psr\Log\LoggerInterface;

class UpdateParticipantRequirementMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private LoggerInterface $logger,
        private GlobalIdResolver $globalIdResolver,
        private ParticipantHelper $participantHelper,
        private readonly RequirementViewerValueResolver $valueResolver
    ) {}

    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $values = $input->offsetGet(offset: 'values');
        $participantToken = $input->offsetGet(offset: 'participantToken');

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $participantToken);
        } catch (ParticipantNotFoundException $e) {
            throw new UserError(message: $e->getMessage());
        }

        $requirements = SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $participant, beforeFlush: function () use ($values, $participant): array {
            $requirements = [];
            $answers = [];

            foreach ($values as $valueInput) {
                $value = $valueInput['value'];
                $requirementId = $valueInput['requirementId'];

                $requirement = $this->globalIdResolver->resolve(uuidOrGlobalId: $requirementId);

                if (!$requirement instanceof Requirement) {
                    $error = sprintf('Unknown requirement with id "%s"', $requirementId);
                    $this->logger->error(message: $error);

                    throw new UserError(message: $error);
                }

                $requirements[] = $requirement;

                $participantRequirement = $answers[$requirement->getId()] ?? $this->em->find(
                    ParticipantRequirement::class,
                    ['requirement' => $requirement->getId(), 'participant' => $participant->getId()],
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$participantRequirement) {
                    $participantRequirement = new ParticipantRequirement(participant: $participant, requirement: $requirement, value: $value);
                    $this->em->persist($participantRequirement);
                } else {
                    $participantRequirement->setValue(value: $value);
                }
                $answers[$requirement->getId()] = $participantRequirement;

                if ($requirement->isOptional() && !$value) {
                    $currentValue = $this->valueResolver->__invoke(requirement: $requirement, contributor: $participant);
                    if (null === $currentValue || false === $currentValue || '' === $currentValue) {
                        $participant->skipOptionalRequirement(key: $requirement->getOptionalSkipKey());
                    }
                }
            }

            return $requirements;
        });

        return ['requirements' => $requirements, 'participant' => $participant];
    }
}
