<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\Step\QuestionnaireStepFormType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateQuestionnaireStepMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, QuestionnaireStep>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $data = $input->getArrayCopy();
        $questionnaireStepId = $input->offsetGet(offset: 'stepId');
        $questionnaireStep = $this->getQuestionnaireStep(questionnaireStepId: $questionnaireStepId, viewer: $viewer);
        $operationType = $data['operationType'];

        unset($data['stepId'], $data['operationType']);

        $form = $this->formFactory->create(type: QuestionnaireStepFormType::class, data: $questionnaireStep);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->em->flush();

        $this->actionLogger->logGraphQLMutation(
            user: $viewer,
            actionType: LogActionType::CREATE === $operationType ? LogActionType::CREATE : LogActionType::EDIT,
            description: sprintf('l\'étape de questionnaire %s du projet %s', $questionnaireStep->getTitle(), $questionnaireStep->getProject()->getTitle()),
            entityType: QuestionnaireStep::class,
            entityId: $questionnaireStep->getId()
        );

        return ['questionnaireStep' => $questionnaireStep];
    }

    public function isGranted(string $questionnaireStepId, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        $questionnaireStep = $this->getQuestionnaireStep(questionnaireStepId: $questionnaireStepId, viewer: $viewer);
        $project = $questionnaireStep->getProject();

        return $this->authorizationChecker->isGranted(
            ProjectVoter::EDIT,
            $project
        );
    }

    public function getQuestionnaireStep(string $questionnaireStepId, User $viewer): QuestionnaireStep
    {
        $questionnaireStep = $this->globalIdResolver->resolve(uuidOrGlobalId: $questionnaireStepId, userOrAnon: $viewer);
        if (!$questionnaireStep instanceof QuestionnaireStep) {
            throw new UserError(message: "Given questionnaireStep id : {$questionnaireStepId} is not valid");
        }

        return $questionnaireStep;
    }
}
