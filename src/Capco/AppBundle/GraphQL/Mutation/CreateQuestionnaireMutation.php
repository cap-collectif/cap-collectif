<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\QuestionnaireCreateType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\AppBundle\Security\QuestionnaireVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class CreateQuestionnaireMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly SettableOwnerResolver $settableOwnerResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, Questionnaire>
     */
    public function __invoke(Argument $input, User $viewer, bool $toLogUserAction = true): array
    {
        $this->formatInput(input: $input);
        $questionnaire = new Questionnaire();
        $questionnaire->setCreator(creator: $viewer);
        $questionnaire->setOwner(
            owner: $this->settableOwnerResolver->__invoke(ownerId: $input->offsetGet(offset: 'owner'), viewer: $viewer)
        );
        $questionnaire->setDescriptionUsingJoditWysiwyg(descriptionUsingJoditWysiwyg: true);

        $form = $this->formFactory->create(type: QuestionnaireCreateType::class, data: $questionnaire);

        $data = $input->getArrayCopy();
        if (isset($data['owner'])) {
            unset($data['owner']);
        }
        $form->submit(submittedData: $data, clearMissing: false);
        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->em->persist($questionnaire);
        $this->em->flush();

        $projectTitle = $questionnaire->getStep()?->getProject()->getTitle();

        if ($toLogUserAction) {
            $this->actionLogger->logGraphQLMutation(
                user: $viewer,
                actionType: LogActionType::CREATE,
                description: sprintf('le formulaire de questionnaire %s%s', $questionnaire->getTitle(), null === $projectTitle ? '' : sprintf(' du projet %s', $projectTitle)),
                entityType: Questionnaire::class,
                entityId: $questionnaire->getId()
            );
        }

        return ['questionnaire' => $questionnaire];
    }

    public function isGranted(?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        return $this->authorizationChecker->isGranted(
            QuestionnaireVoter::CREATE,
            new Questionnaire()
        );
    }
}
