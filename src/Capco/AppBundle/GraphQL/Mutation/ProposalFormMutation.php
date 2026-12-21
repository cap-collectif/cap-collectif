<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class ProposalFormMutation
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProposalFormRepository $proposalFormRepository,
        private readonly QuestionnaireRepository $questionnaireRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function setEvaluationForm(Argument $input): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $proposalForm = $this->proposalFormRepository->find(id: $arguments['proposalFormId']);

        if (!$proposalForm) {
            throw new UserError(message: sprintf('Unknown proposal form with id "%d"', $arguments['proposalFormId']));
        }

        $evaluationForm = $this->questionnaireRepository->find(
            id: GlobalId::fromGlobalId(globalId: $arguments['evaluationFormId'])['id']
        );

        $proposalForm->setEvaluationForm($evaluationForm);

        $this->em->flush();

        return ['proposalForm' => $proposalForm];
    }
}
