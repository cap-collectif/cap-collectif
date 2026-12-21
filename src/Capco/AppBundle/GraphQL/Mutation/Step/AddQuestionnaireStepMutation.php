<?php

namespace Capco\AppBundle\GraphQL\Mutation\Step;

use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\AddStepService;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class AddQuestionnaireStepMutation implements MutationInterface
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

        /** * @var QuestionnaireStep $step  */
        ['step' => $step] = $this->addStepService->addStep(input: $input, viewer: $viewer, stepType: 'QUESTIONNAIRE');
        $questionnaire = $step->getQuestionnaire();

        $owner = $step->getProject()->getOwner() ?? $viewer;
        $questionnaire->setCreator($viewer);
        $questionnaire->setOwner($owner);

        $this->em->flush();

        return ['step' => $step];
    }
}
