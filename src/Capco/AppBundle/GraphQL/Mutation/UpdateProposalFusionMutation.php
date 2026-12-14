<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Form\ProposalFusionType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateProposalFusionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private FormFactoryInterface $formFactory,
        private GlobalIdResolver $globalIdResolver
    ) {}

    public function __invoke(Argument $input, $user): array
    {
        $this->formatInput(input: $input);
        $proposalIds = $input->getArrayCopy()['fromProposals'];
        $proposalId = $input->getArrayCopy()['proposalId'];

        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user);
        if (!$proposal) {
            throw new UserError(message: "Unknown proposal to merge with id: {$proposalId}");
        }

        $beforeChildProposalIds = $proposal->getChildConnections()->map(fn ($entity) => $entity->getId());

        $proposalForm = $proposal->getProposalForm();
        $proposalUuids = [];
        foreach ($proposalIds as $key => $id) {
            $child = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $user);
            if (!$child) {
                throw new UserError(message: "Unknown proposal to merge with globalId: {$id}");
            }
            if ($child->getProposalForm() !== $proposalForm) {
                throw new UserError(message: 'All proposals to merge should have the same proposalForm.');
            }
            $proposalUuids[] = $child->getId();
        }

        $form = $this->formFactory->create(type: ProposalFusionType::class, data: $proposal, options: [
            'proposalForm' => $proposalForm,
        ]);
        $form->submit(submittedData: ['childConnections' => $proposalUuids], clearMissing: false);

        if (!$form->isValid()) {
            throw new UserError(message: 'Invalid data.');
        }

        $this->em->flush();

        $afterChildProposalIds = $proposal->getChildConnections()->map(fn ($entity) => $entity->getId());
        $removedMergedFromIds = $beforeChildProposalIds->filter(fn ($id) => !$afterChildProposalIds->contains($id));
        $removedMergedFrom = [];
        foreach ($removedMergedFromIds as $id) {
            $removedMergedFrom[] = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $user);
        }

        return ['proposal' => $proposal, 'removedMergedFrom' => $removedMergedFrom];
    }
}
