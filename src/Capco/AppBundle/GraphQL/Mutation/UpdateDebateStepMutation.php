<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\DebateStepType;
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

class UpdateDebateStepMutation implements MutationInterface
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
     * @return array<string, DebateStep>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $data = $input->getArrayCopy();
        $debateStepId = $input->offsetGet(offset: 'id');
        $debateStep = $this->getDebateStep(debateStepId: $debateStepId, viewer: $viewer);
        $operationType = $input->offsetGet(offset: 'operationType');

        unset($data['id'], $data['operationType']);

        $form = $this->formFactory->create(type: DebateStepType::class, data: $debateStep);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->em->flush();

        $this->actionLogger->logGraphQLMutation(
            user: $viewer,
            actionType: LogActionType::CREATE === $operationType ? LogActionType::CREATE : LogActionType::EDIT,
            description: sprintf(
                'l\'étape %s du projet %s',
                $debateStep->getTitle(),
                $debateStep->getProject()->getTitle()
            ),
            entityType: DebateStep::class,
            entityId: $debateStep->getId()
        );

        return ['debateStep' => $debateStep];
    }

    public function isGranted(string $debateStepId, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        $debateStep = $this->getDebateStep(debateStepId: $debateStepId, viewer: $viewer);
        $project = $debateStep->getProject();

        return $this->authorizationChecker->isGranted(
            ProjectVoter::EDIT,
            $project
        );
    }

    public function getDebateStep(string $debateStepId, User $viewer): DebateStep
    {
        $debate = $this->globalIdResolver->resolve(uuidOrGlobalId: $debateStepId, userOrAnon: $viewer);
        if (!$debate instanceof DebateStep) {
            throw new UserError(message: "Given debateStep id : {$debateStepId} is not valid");
        }

        return $debate;
    }
}
