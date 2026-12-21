<?php

namespace Capco\AppBundle\GraphQL\Mutation\Step;

use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\AddStepService;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class AddDebateStepMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly AddStepService $addStepService
    ) {}

    /**
     * @return array<string, AbstractStep>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        /** @var AbstractStep $step */
        ['step' => $step] = $this->addStepService->addStep(input: $input, viewer: $viewer, stepType: 'DEBATE');

        return ['step' => $step];
    }
}
