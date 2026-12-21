<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProposalForm;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\CategoryImage;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Enum\ViewConfiguration;
use Capco\AppBundle\Exception\ViewConfigurationException;
use Capco\AppBundle\Form\ProposalDistrictType;
use Capco\AppBundle\Form\ProposalFormUpdateType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Query\QueryCategoryImagesResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Traits\QuestionPersisterTrait;
use Capco\AppBundle\Helper\QuestionJumpsHandler;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\CategoryImageRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\MultipleChoiceQuestionRepository;
use Capco\AppBundle\Repository\ProposalDistrictRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\QuestionnaireAbstractQuestionRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UpdateProposalFormMutation extends AbstractProposalFormMutation
{
    use MutationTrait;
    use QuestionPersisterTrait;
    private readonly ProposalDistrictRepository $proposalDistrictRepository;

    public function __construct(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        AuthorizationCheckerInterface $authorizationChecker,
        protected MultipleChoiceQuestionRepository $choiceQuestionRepository,
        protected Indexer $indexer,
        protected ValidatorInterface $colorValidator,
        protected AbstractQuestionRepository $abstractQuestionRepo,
        protected QuestionnaireAbstractQuestionRepository $questionRepo,
        private readonly FormFactoryInterface $formFactory,
        private readonly ProposalFormRepository $proposalFormRepo,
        private LoggerInterface $logger,
        private readonly MediaRepository $mediaRepository,
        private readonly QueryCategoryImagesResolver $categoryImagesResolver,
        private readonly CategoryImageRepository $categoryImageRepository,
        private readonly Manager $toggleManager,
        private readonly QuestionJumpsHandler $questionJumpsHandler,
        private readonly ActionLogger $actionLogger
    ) {
        parent::__construct(em: $em, globalIdResolver: $globalIdResolver, authorizationChecker: $authorizationChecker);
    }

    /**
     * @return array<string, ProposalForm>
     */
    public function __invoke(Argument $input, User $viewer, bool $toLogUserAction = false): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();
        $this->questionJumpsHandler->unsetJumps(questionnaire: $arguments);
        $id = $arguments['proposalFormId'];
        $operationType = $input->offsetGet(offset: 'operationType');
        $oldChoices = null;

        $toLogUserAction = $toLogUserAction || $input->offsetGet(offset: 'isLogged');

        $proposalForm = $this->getProposalFormFromUUID(uuid: $id);

        unset($arguments['proposalFormId'], $arguments['operationType'], $arguments['isLogged']);

        $form = $this->formFactory->create(type: ProposalFormUpdateType::class, data: $proposalForm);
        $arguments = $this->districtsProcess(proposalForm: $proposalForm, arguments: $arguments);
        $arguments = $this->categoriesProcess(proposalForm: $proposalForm, arguments: $arguments);

        $hasViewConfigurationChanged = $this->getViewConfigurationChanged(
            arguments: $arguments,
            proposalForm: $proposalForm
        );

        if (isset($arguments['questions'])) {
            $oldChoices = $this->getQuestionChoicesValues(questionnableId: $proposalForm->getId());
            $this->handleQuestions(form: $form, entity: $proposalForm, arguments: $arguments, type: 'proposal');
        } else {
            $form->submit(submittedData: $arguments, clearMissing: false);
        }

        if ($form->isSubmitted() && !$form->isValid()) {
            $this->logger->error(message: __METHOD__ . $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        try {
            ViewConfiguration::checkProposalForm(proposalForm: $proposalForm);
        } catch (ViewConfigurationException $exception) {
            throw new UserError(message: $exception->getMessage());
        }

        if ($hasViewConfigurationChanged) {
            ViewConfiguration::updateStepsFromProposal(proposalForm: $proposalForm);
        }

        // Associate the new categoryImage from uploaded image to proposalCategory
        $arguments = $this->associateNewCategoryImageToProposalCategory(proposalForm: $proposalForm, arguments: $arguments);

        $this->em->flush();
        $this->questionJumpsHandler->saveJumps(arguments: $input->getArrayCopy(), entity: $proposalForm);
        $this->reIndexChoices(oldChoices: $oldChoices, proposalForm: $proposalForm);

        if ($toLogUserAction) {
            $actionDescription = sprintf('le formulaire de dépôt %s', $proposalForm->getTitle());

            if (null !== $proposalForm->getProject()) {
                $actionDescription .= sprintf(' du projet %s', $proposalForm->getProject()->getTitle());
            }

            $this->actionLogger->logGraphQLMutation(
                user: $viewer,
                actionType: LogActionType::CREATE === $operationType ? LogActionType::CREATE : LogActionType::EDIT,
                description: $actionDescription,
                entityType: ProposalForm::class,
                entityId: $proposalForm->getId()
            );
        }

        return ['proposalForm' => $proposalForm];
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function getViewConfigurationChanged(array $arguments, ProposalForm $proposalForm): bool
    {
        return (\array_key_exists(key: 'isGridViewEnabled', array: $arguments)
            && $arguments['isGridViewEnabled'] !== $proposalForm->isGridViewEnabled())
            || (\array_key_exists(key: 'isListViewEnabled', array: $arguments)
                && $arguments['isListViewEnabled'] !== $proposalForm->isListViewEnabled())
            || (\array_key_exists(key: 'isMapViewEnabled', array: $arguments)
                && $arguments['isMapViewEnabled'] !== $proposalForm->isMapViewEnabled());
    }

    private function getProposalFormFromUUID(string $uuid): ProposalForm
    {
        $proposalForm = $this->proposalFormRepo->find(id: $uuid);
        if (!$proposalForm) {
            throw new UserError(message: sprintf('Unknown proposal form with id "%s"', $uuid));
        }

        return $proposalForm;
    }

    private function reIndexChoices(?array $oldChoices, ProposalForm $proposalForm): void
    {
        if (isset($oldChoices)) {
            // We index all the question choices synchronously to avoid a
            // difference between datas saved in db and in elasticsearch.
            $newChoices = $this->getQuestionChoicesValues(questionnableId: $proposalForm->getId());
            $mergedChoices = array_unique(array: array_merge($oldChoices, $newChoices));
            if (\count(value: $mergedChoices) < 1500) {
                $this->indexQuestionChoicesValues(questionChoices: $mergedChoices);
            }
        }
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function associateNewCategoryImageToProposalCategory(
        ProposalForm $proposalForm,
        array $arguments
    ): array {
        if (isset($arguments['categories'])) {
            $proposalCategories = $proposalForm->getCategories();

            /** @var ProposalCategory $proposalCategory */
            foreach ($proposalCategories as $proposalCategory) {
                foreach ($arguments['categories'] as &$category) {
                    if (
                        isset($category['newCategoryImage'])
                        && null !== $category['newCategoryImage']
                        && !$this->categoryImageRepository->findByImage(
                            $category['newCategoryImage']
                        )
                        && $category['name'] === $proposalCategory->getName()
                    ) {
                        $image = $this->mediaRepository->find(id: $category['newCategoryImage']);
                        if (null !== $image) {
                            $categoryImage = (new CategoryImage())->setImage(
                                image: $this->mediaRepository->find(id: $image)
                            );
                            $proposalCategory->setCategoryImage(categoryImage: $categoryImage);
                        }
                    }
                    unset($category);
                }
            }
        }

        return $arguments;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function districtsProcess(ProposalForm $proposalForm, array $arguments): array
    {
        if (isset($arguments['districts'])) {
            $updateDistricts = [];
            $newDistricts = [];
            foreach ($arguments['districts'] as $district) {
                if (isset($district['id'])) {
                    $id = GlobalId::fromGlobalId(globalId: $district['id'])['id'];
                    $updateDistricts[$id] = $district;
                } else {
                    $newDistricts[] = $district;
                }
            }

            foreach ($proposalForm->getDistricts() as $district) {
                if (isset($updateDistricts[$district->getId()])) {
                    $districtData = $updateDistricts[$district->getId()];
                    unset($districtData['id']);
                    LocaleUtils::indexTranslations(values: $districtData);
                    $form = $this->formFactory->create(type: ProposalDistrictType::class, data: $district);
                    $form->submit(submittedData: $districtData, clearMissing: false);
                    if (!$form->isValid()) {
                        $this->logger->error(message: __METHOD__ . $form->getErrors(deep: true, flatten: false));

                        throw GraphQLException::fromFormErrors(form: $form);
                    }
                } else {
                    $this->em->remove($district);
                }
            }

            foreach ($newDistricts as $districtData) {
                $district = new ProposalDistrict();
                $proposalForm->addDistrict(district: $district);
                $form = $this->formFactory->create(type: ProposalDistrictType::class, data: $district);
                LocaleUtils::indexTranslations(values: $districtData);
                $form->submit(submittedData: $districtData, clearMissing: false);
                if (!$form->isValid()) {
                    $this->logger->error(message: __METHOD__ . $form->getErrors(deep: true, flatten: false));

                    throw GraphQLException::fromFormErrors(form: $form);
                }

                $this->em->persist($district);
            }

            $this->em->flush();
        }

        unset($arguments['districts']);

        return $arguments;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function categoriesProcess(ProposalForm $proposalForm, array $arguments): array
    {
        if (isset($arguments['categories'])) {
            $categoriesIds = [];
            foreach ($arguments['categories'] as $dataCategory) {
                if (isset($dataCategory['id'])) {
                    $categoriesIds[] = $dataCategory['id'];
                }
            }

            foreach ($proposalForm->getCategories() as $position => $category) {
                if (!\in_array(needle: $category->getId(), haystack: $categoriesIds, strict: true)) {
                    $deletedCategory = [
                        'id' => $category->getId(),
                        'name' => 'NULL',
                    ];
                    // Add deleted category.
                    array_splice(array: $arguments['categories'], offset: $position, length: 0, replacement: [$deletedCategory]);
                }
            }
        }

        return $arguments;
    }

    private function defaultBorderIfEnabled(array $dataDistrict): array
    {
        if (
            !isset($dataDistrict['border'])
            || !isset($dataDistrict['border']['enabled'])
            || !$dataDistrict['border']['enabled']
        ) {
            return $dataDistrict;
        }

        if (!isset($dataDistrict['border']['opacity']) || !$dataDistrict['border']['opacity']) {
            $dataDistrict['border']['opacity'] = 1;
        }
        if (!isset($dataDistrict['border']['size']) || !$dataDistrict['border']['size']) {
            $dataDistrict['border']['size'] = 1;
        }
        if (!isset($dataDistrict['border']['color']) || !$dataDistrict['border']['color']) {
            $dataDistrict['border']['color'] = '#000000';
        }

        return $dataDistrict;
    }

    private function defaultBackgroundIfEnabled(array $dataDistrict): array
    {
        if (
            !isset($dataDistrict['background'])
            || !isset($dataDistrict['background']['enabled'])
            || !$dataDistrict['background']['enabled']
        ) {
            return $dataDistrict;
        }

        if (
            !isset($dataDistrict['background']['opacity'])
            || !$dataDistrict['background']['opacity']
        ) {
            $dataDistrict['background']['opacity'] = 0.2;
        }
        if (!isset($dataDistrict['background']['color']) || !$dataDistrict['background']['color']) {
            $dataDistrict['background']['color'] = '#FFFFFF';
        }

        return $dataDistrict;
    }
}
