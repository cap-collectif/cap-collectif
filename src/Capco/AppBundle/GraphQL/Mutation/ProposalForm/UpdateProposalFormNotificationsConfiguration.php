<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProposalForm;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Form\ProposalFormNotificationsConfigurationType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateProposalFormNotificationsConfiguration extends AbstractProposalFormMutation
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $entityManager,
        GlobalIdResolver $globalIdResolver,
        AuthorizationCheckerInterface $authorizationChecker,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct(em: $entityManager, globalIdResolver: $globalIdResolver, authorizationChecker: $authorizationChecker);
    }

    /**
     * @return array<string, ProposalForm>
     */
    public function __invoke(Argument $input, User $viewer)
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $proposalForm = $this->getProposalForm(id: $arguments['proposalFormId'], viewer: $viewer);

        unset($arguments['proposalFormId']);

        $form = $this->formFactory->create(
            type: ProposalFormNotificationsConfigurationType::class,
            data: $proposalForm->getNotificationsConfiguration()
        );

        $form->submit(submittedData: $arguments, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(
                message: static::class
                    . ' updateNotificationsConfiguration: '
                    . (string) $form->getErrors(deep: true, flatten: false)
            );

            throw new UserError(message: 'Can\'t change the notification config!');
        }

        $this->em->flush();

        return ['proposalForm' => $proposalForm];
    }
}
