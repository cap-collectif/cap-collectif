<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Form\ProposalDistrictAdminType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Form\FormFactoryInterface;

class DistrictMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    public function __invoke(Argument $input, $viewer): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();
        $district = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['districtId'], userOrAnon: $viewer);

        if (!$district) {
            throw new UserError(message: sprintf('Unknown district with id "%d"', $values['districtId']));
        }
        unset($values['districtId']); // This only usefull to retrieve the district

        $form = $this->formFactory->create(type: ProposalDistrictAdminType::class, data: $district);
        $form->submit(submittedData: $values);

        if (!$form->isValid()) {
            throw new UserError(message: 'Input not valid.');
        }

        $this->entityManager->flush();

        return ['district' => $district];
    }
}
