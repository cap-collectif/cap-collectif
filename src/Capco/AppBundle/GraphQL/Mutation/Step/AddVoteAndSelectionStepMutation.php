<?php

namespace Capco\AppBundle\GraphQL\Mutation\Step;

use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\AddStepService;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class AddVoteAndSelectionStepMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly AddStepService $addStepService,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        /** * @var SelectionStep $step  */
        ['step' => $step] = $this->addStepService->addStep(input: $input, viewer: $viewer, stepType: 'VOTE_AND_SELECTION');

        $requirements = [
            (new Requirement())->setType(type: Requirement::FIRSTNAME),
            (new Requirement())->setType(type: Requirement::LASTNAME),
            (new Requirement())->setType(type: Requirement::DATE_OF_BIRTH),
            (new Requirement())->setType(type: Requirement::POSTAL_ADDRESS),
        ];

        foreach ($requirements as $index => $requirement) {
            $requirement->setPosition(position: $index);
            $this->em->persist($requirement);
            $step->addRequirement($requirement);
        }

        $this->em->flush();

        return ['step' => $step];
    }
}
