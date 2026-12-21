<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProposalForm;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\ProposalFormCreateType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\AppBundle\Security\ProposalFormVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class CreateProposalFormMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly EntityManagerInterface $em,
        private readonly SettableOwnerResolver $settableOwnerResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, ProposalForm>
     */
    public function __invoke(Argument $input, User $viewer, bool $toLogUserAction = true): array
    {
        $this->formatInput(input: $input);
        $proposalForm = new ProposalForm();
        $proposalForm->setDescriptionUsingJoditWysiwyg(descriptionUsingJoditWysiwyg: true);

        $form = $this->formFactory->create(type: ProposalFormCreateType::class, data: $proposalForm);

        $data = $input->getArrayCopy();
        unset($data['owner']);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            throw new UserError(message: 'Input not valid : ' . $form->getErrors(deep: true, flatten: false));
        }

        $proposalForm->setOwner(
            owner: $this->settableOwnerResolver->__invoke(ownerId: $input->offsetGet(offset: 'owner'), viewer: $viewer)
        );
        $proposalForm->setCreator(creator: $viewer);
        $proposalForm->setAllowAknowledge(allowAknowledge: true);

        $this->em->persist($proposalForm);
        $this->em->flush();

        if ($toLogUserAction) {
            $projetTitle = $proposalForm->getProject()?->getTitle();

            $this->actionLogger->logGraphQLMutation(
                user: $viewer,
                actionType: LogActionType::CREATE,
                description: sprintf('le formulaire de dépôt %s%s', $proposalForm->getTitle(), null === $projetTitle ? '' : sprintf(' du projet %s', $projetTitle)),
                entityType: ProposalForm::class,
                entityId: $proposalForm->getId()
            );
        }

        return ['proposalForm' => $proposalForm];
    }

    public function isGranted(): bool
    {
        return $this->authorizationChecker->isGranted(ProposalFormVoter::CREATE, new ProposalForm());
    }
}
