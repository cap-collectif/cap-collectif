<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Form\ProposalFusionType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class CreateProposalFusionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly ProposalRepository $proposalRepo,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly LoggerInterface $logger,
        private readonly Indexer $indexer
    ) {}

    /**
     * @return array<string, Proposal>
     */
    public function __invoke(Argument $input, User $author): array
    {
        $this->formatInput(input: $input);
        $proposalIds = array_unique(array: $input->getArrayCopy()['fromProposals']);
        $title = $input->offsetGet(offset: 'title');
        $body = $input->offsetGet(offset: 'description');

        if (\count(value: $proposalIds) < 2) {
            throw new UserError(message: 'You must specify at least 2 proposals to merge.');
        }

        $proposalForm = null;
        $proposalUuids = [];
        foreach ($proposalIds as $key => $id) {
            $child = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $author);
            if (!$child) {
                throw new UserError(message: 'Unknown proposal to merge with id: ' . var_export(value: $id, return: true));
            }
            $proposalUuids[] = $child->getId();
            if (0 === $key) {
                $proposalForm = $child->getProposalForm();
            } elseif ($child->getProposalForm() !== $proposalForm) {
                throw new UserError(message: 'All proposals to merge should have the same proposalForm.');
            }
        }

        $proposal = (new Proposal())
            ->setAuthor(author: $author)
            ->setTitle(title: $title)
            ->setProposalForm(proposalForm: $proposalForm)
        ;

        if ($body) {
            $proposal->setBody(body: $body);
        }

        $form = $this->formFactory->create(type: ProposalFusionType::class, data: $proposal, options: [
            'proposalForm' => $proposalForm,
        ]);
        $form->submit(submittedData: ['childConnections' => $proposalUuids], clearMissing: false);

        if (!$form->isValid()) {
            throw new UserError(message: 'Invalid data.');
        }

        if (
            $proposalForm->getStep()
            && ($defaultStatus = $proposalForm->getStep()->getDefaultStatus())
        ) {
            $proposal->setStatus(status: $defaultStatus);
        }

        $this->em->persist($proposal);
        $this->em->flush();
        $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal);
        $this->indexer->finishBulk();

        return ['proposal' => $proposal];
    }
}
