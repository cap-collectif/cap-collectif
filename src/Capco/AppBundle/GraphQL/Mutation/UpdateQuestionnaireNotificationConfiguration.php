<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Form\QuestionnaireNotificationConfigurationType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\QuestionnaireVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateQuestionnaireNotificationConfiguration implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly FormFactoryInterface $formFactory,
        private readonly EntityManagerInterface $em,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $arguments, User $viewer): array
    {
        $this->formatInput(input: $arguments);
        $data = $arguments->getArrayCopy();
        $questionnaireId = $arguments->offsetGet(offset: 'questionnaireId');
        $questionnaire = $this->globalIdResolver->resolve(uuidOrGlobalId: $questionnaireId, userOrAnon: $viewer);

        unset($data['questionnaireId']);

        $form = $this->formFactory->create(
            type: QuestionnaireNotificationConfigurationType::class,
            data: $questionnaire->getNotificationsConfiguration()
        );
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . $form->getErrors(deep: true, flatten: false)->__toString());

            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->em->flush();

        return ['questionnaire' => $questionnaire];
    }

    public function isGranted(string $id, User $viewer): bool
    {
        $questionnaire = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        if ($questionnaire) {
            return $this->authorizationChecker->isGranted(QuestionnaireVoter::EDIT, $questionnaire);
        }

        return false;
    }
}
