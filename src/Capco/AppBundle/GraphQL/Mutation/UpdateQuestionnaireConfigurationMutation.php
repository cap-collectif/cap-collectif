<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\QuestionnaireConfigurationUpdateType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Traits\QuestionPersisterTrait;
use Capco\AppBundle\Helper\QuestionJumpsHandler;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\MultipleChoiceQuestionRepository;
use Capco\AppBundle\Repository\QuestionnaireAbstractQuestionRepository;
use Capco\AppBundle\Security\QuestionnaireVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UpdateQuestionnaireConfigurationMutation implements MutationInterface
{
    use MutationTrait;
    use QuestionPersisterTrait;

    private readonly EntityManagerInterface $em;
    private readonly LoggerInterface $logger;

    /** used in QuestionPersisterTrait */
    private readonly QuestionnaireAbstractQuestionRepository $questionRepo;
    private readonly AbstractQuestionRepository $abstractQuestionRepo;
    private readonly Indexer $indexer;
    private readonly MultipleChoiceQuestionRepository $choiceQuestionRepository;
    private readonly ValidatorInterface $colorValidator;

    public function __construct(
        EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver,
        QuestionnaireAbstractQuestionRepository $questionRepo,
        AbstractQuestionRepository $abstractQuestionRepo,
        MultipleChoiceQuestionRepository $choiceQuestionRepository,
        LoggerInterface $logger,
        Indexer $indexer,
        ValidatorInterface $colorValidator,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly QuestionJumpsHandler $questionJumpsHandler,
        private readonly ActionLogger $actionLogger
    ) {
        $this->em = $em;
        $this->questionRepo = $questionRepo;
        $this->abstractQuestionRepo = $abstractQuestionRepo;
        $this->logger = $logger;
        $this->indexer = $indexer;
        $this->colorValidator = $colorValidator;
        $this->choiceQuestionRepository = $choiceQuestionRepository;
    }

    public function __invoke(Argument $input, User $viewer, bool $toLogUserAction = false): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        // we remove jumps from this array to handle it later when questions are already saved
        $this->questionJumpsHandler->unsetJumps(questionnaire: $arguments);

        $toLogUserAction = $toLogUserAction || ($arguments['isLogged'] ?? false);

        $questionnaire = $this->getQuestionnaire(questionnaireId: $arguments['questionnaireId'], viewer: $viewer);
        $oldChoices = null;
        unset($arguments['questionnaireId'], $arguments['isLogged']);

        $questionnaire->setUpdatedAt(updatedAt: new \DateTime());

        $form = $this->formFactory->create(
            type: QuestionnaireConfigurationUpdateType::class,
            data: $questionnaire
        );

        if (isset($arguments['questions'])) {
            $oldChoices = $this->getQuestionChoicesValues(questionnableId: $questionnaire->getId());
            $this->handleQuestions(form: $form, entity: $questionnaire, arguments: $arguments, type: 'questionnaire');
        } else {
            $form->submit(submittedData: $arguments, clearMissing: false);
        }

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . $form->getErrors(deep: true, flatten: false)->__toString());

            throw GraphQLException::fromFormErrors(form: $form);
        }
        $this->em->flush();

        if ($toLogUserAction) {
            $projectTitle = $questionnaire->getStep()?->getProject()->getTitle();

            $type = 'de questionnaire';

            if ('QUESTIONNAIRE_ANALYSIS' === $questionnaire->getType()) {
                $type = 'de questionnaire d\'analyse';
            }

            $this->actionLogger->logGraphQLMutation(
                user: $viewer,
                actionType: LogActionType::EDIT,
                description: sprintf('le formulaire %s %s%s', $type, $questionnaire->getTitle(), null === $projectTitle ? '' : sprintf(' du projet %s', $projectTitle)),
                entityType: Questionnaire::class,
                entityId: $questionnaire->getId()
            );
        }

        $this->questionJumpsHandler->saveJumps(arguments: $input->getArrayCopy(), entity: $questionnaire);
        $this->reIndex(oldChoices: $oldChoices, questionnaireId: $questionnaire->getId());

        return ['questionnaire' => $questionnaire];
    }

    public function isGranted(string $id, User $viewer): bool
    {
        $questionnaire = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        if ($questionnaire instanceof Questionnaire) {
            return $this->authorizationChecker->isGranted(QuestionnaireVoter::EDIT, $questionnaire);
        }

        return false;
    }

    private function getQuestionnaire($questionnaireId, $viewer): Questionnaire
    {
        $questionnaire = $this->globalIdResolver->resolve(uuidOrGlobalId: $questionnaireId, userOrAnon: $viewer);
        if (!$questionnaire instanceof Questionnaire) {
            throw new UserError(message: 'Questionnaire not found.');
        }

        return $questionnaire;
    }

    private function reIndex(?array $oldChoices, string $questionnaireId): void
    {
        if (isset($oldChoices)) {
            // We index all the question choices synchronously to avoid a
            // difference between datas saved in db and in elasticsearch.
            $newChoices = $this->getQuestionChoicesValues(questionnableId: $questionnaireId);
            $mergedChoices = array_unique(array: array_merge($oldChoices, $newChoices));
            if (\count(value: $mergedChoices) < 1500) {
                $this->indexQuestionChoicesValues(questionChoices: $mergedChoices);
            }
        }
    }
}
