<?php

namespace Capco\AppBundle\GraphQL\Mutation\Step;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\AddStepService;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class AddOtherStepMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly AddStepService $addStepService
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        ['step' => $step] = $this->addStepService->addStep(input: $input, viewer: $viewer, stepType: 'OTHER');

        return ['step' => $step];
    }
}
