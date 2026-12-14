<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\UserRequirement;
use Capco\AppBundle\GraphQL\Resolver\Requirement\RequirementViewerValueResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Capco\AppBundle\Repository\RequirementRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;

class UpdateRequirementMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RequirementRepository $requirementRepository,
        private readonly LoggerInterface $logger,
        private readonly RequirementViewerValueResolver $valueResolver
    ) {}

    public function __invoke(Argument $input, User $user): array
    {
        $this->formatInput(input: $input);
        $values = $input->offsetGet(offset: 'values');

        $requirements = SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $user, beforeFlush: function () use ($values, $user): array {
            $requirements = [];
            $answers = [];
            foreach ($values as $valueInput) {
                $value = $valueInput['value'];
                $requirementId = $valueInput['requirementId'];

                $requirementId = GlobalId::fromGlobalId(globalId: $requirementId)['id'];
                $requirement = $this->requirementRepository->find(id: $requirementId);

                if (!$requirement instanceof Requirement) {
                    $error = sprintf('Unknown requirement with id "%s"', $requirementId);
                    $this->logger->error(message: $error);

                    throw new UserError(message: $error);
                }

                $requirements[] = $requirement;

                $userRequirement = $answers[$requirement->getId()] ?? $this->em->find(
                    UserRequirement::class,
                    ['requirement' => $requirement->getId(), 'user' => $user->getId()],
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$userRequirement) {
                    $userRequirement = new UserRequirement(user: $user, requirement: $requirement, value: $value);
                    $this->em->persist($userRequirement);
                } else {
                    $userRequirement->setValue(value: $value);
                }
                $answers[$requirement->getId()] = $userRequirement;

                if ($requirement->isOptional() && !$value) {
                    $currentValue = $this->valueResolver->__invoke(requirement: $requirement, contributor: $user);
                    if (null === $currentValue || false === $currentValue || '' === $currentValue) {
                        $user->skipOptionalRequirement(key: $requirement->getOptionalSkipKey());
                    }
                }
            }

            return $requirements;
        });

        return ['requirements' => $requirements, 'viewer' => $user];
    }
}
