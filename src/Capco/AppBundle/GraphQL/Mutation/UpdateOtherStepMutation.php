<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Client\HubApiGreenClient;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\Step\OtherStepFormType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Project\ProjectUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\Step\StepAccessResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Service\HubDocumentsStepGuard;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Response;

class UpdateOtherStepMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly ActionLogger $actionLogger,
        private readonly HubApiGreenClient $hubApiGreenClient,
        private readonly Manager $toggleManager,
        private readonly ProjectUrlResolver $projectUrlResolver,
        private readonly HubDocumentsStepGuard $hubDocumentsStepGuard,
        private readonly StepAccessResolver $stepAccessResolver
    ) {}

    /**
     * @return array<string, OtherStep>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $data = $input->getArrayCopy();

        $step = $this->getStep(stepId: $data['stepId'], viewer: $viewer);
        $previousHubMetadata = $step->getHubMetadata();
        $previousHubMetadataEnabled = $previousHubMetadata?->isEnabled();
        $previousAiotCode = $previousHubMetadata?->getAiotCode();
        $previousFolderNumber = $previousHubMetadata?->getFolderNumber();
        $previousContactEmail = $previousHubMetadata?->getContactEmail();
        if ($this->hubDocumentsStepGuard->isProtectedDocumentsStep(step: $step)) {
            unset($data['body']);
        }
        $step->setTitle(title: '');

        $operationType = $data['operationType'];

        unset($data['stepId'], $data['operationType']);

        $hubMetadataRequired = (bool) ($data['hubMetadata']['enabled'] ?? false);
        $form = $this->formFactory->create(type: OtherStepFormType::class, data: $step, options: [
            'hub_metadata_required' => $hubMetadataRequired,
        ]);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        if ($step->getHubMetadata()?->isEnabled() && !$step->getHubMetadata()->isComplete()) {
            throw GraphQLException::fromString(message: 'Hub API Green metadata is required when the association is enabled.');
        }

        $hubMetadata = $step->getHubMetadata();
        $hubMetadataChanged = $previousHubMetadataEnabled !== $hubMetadata?->isEnabled()
            || $previousAiotCode !== $hubMetadata?->getAiotCode()
            || $previousFolderNumber !== $hubMetadata?->getFolderNumber()
            || $previousContactEmail !== $hubMetadata?->getContactEmail();
        $project = $step->getProject();
        if (
            $this->toggleManager->isActive(name: Manager::hub_api_green)
            && $hubMetadata?->isEnabled()
            && $hubMetadata->isComplete()
            && $hubMetadataChanged
            && $project
            && $this->hubDocumentsStepGuard->isProtectedDocumentsProject(project: $project)
        ) {
            try {
                $this->hubApiGreenClient->associateFolder(step: $step, metadata: $hubMetadata, consultationUrl: $this->projectUrlResolver->__invoke(project: $project));
            } catch (\RuntimeException $exception) {
                $this->logger->error(message: 'Hub API Green folder association failed while updating an other step.', context: [
                    'stepId' => $step->getId(),
                    'exception' => $exception,
                ]);

                $message = Response::HTTP_CONFLICT === $exception->getCode()
                    ? $exception->getMessage()
                    : 'L’association du dossier au registre a échoué. Vérifiez le numéro de dossier, le code AIOT et l’adresse e-mail de contact, puis réessayez.';

                throw GraphQLException::fromString(message: $message);
            }
        }

        $this->em->flush();

        $this->actionLogger->logGraphQLMutation(
            user: $viewer,
            actionType: LogActionType::CREATE === $operationType ? LogActionType::CREATE : LogActionType::EDIT,
            description: sprintf('l\'étape %s du projet %s', $step->getTitle(), $step->getProject()->getTitle()),
            entityType: $step::class,
            entityId: $step->getId()
        );

        return ['step' => $step];
    }

    public function isGranted(string $stepId, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }
        $step = $this->getStep(stepId: $stepId, viewer: $viewer);

        return $this->stepAccessResolver->canEdit(step: $step, viewer: $viewer);
    }

    private function getStep(string $stepId, User $viewer): OtherStep
    {
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer);
        if (!$step instanceof OtherStep) {
            throw new UserError(message: 'Given step is not of type OtherStep');
        }

        return $step;
    }
}
