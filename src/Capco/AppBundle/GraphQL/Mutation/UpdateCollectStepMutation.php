<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Client\HubApiGreenClient;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\Step\CollectStepFormType;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Service\ProposalStepSplitViewService;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Notifier\ProposalNotifier;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\HubMetadataRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\AppBundle\Service\HubDocumentsStepGuard;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateCollectStepMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly ProposalStepSplitViewService $proposalStepSplitViewService,
        private readonly ActionLogger $actionLogger,
        private readonly HubApiGreenClient $hubApiGreenClient,
        private readonly HubMetadataRepository $hubMetadataRepository,
        private readonly HubDocumentsStepGuard $hubDocumentsStepGuard,
        private readonly Manager $toggleManager,
        private readonly CollectStepRepository $collectStepRepository,
        private readonly ProposalRepository $proposalRepository,
        private readonly Indexer $indexer,
        private readonly ProposalFormProposalsDataLoader $proposalFormProposalsDataLoader,
        private readonly ProjectParticipantsTotalCountCacheHandler $participantsTotalCountCacheHandler,
        private readonly ProposalNotifier $proposalNotifier
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $data = $input->getArrayCopy();
        $collectStepId = $input->offsetGet(offset: 'stepId');
        $operationType = $input->offsetGet(offset: 'operationType');
        $confirmPublishPendingProposals = $data['confirmPublishPendingProposals'] ?? null;

        $collectStep = $this->getCollectStep(collectStepId: $collectStepId, viewer: $viewer);

        unset($data['stepId'], $data['operationType'], $data['confirmPublishPendingProposals']);

        $hasPriorModerationSetting = array_key_exists(key: 'isProposalModerationEnabled', array: $data);
        if ($hasPriorModerationSetting && null === $data['isProposalModerationEnabled']) {
            throw new UserError(message: 'isProposalModerationEnabled must be true or false.');
        }

        $publicationResult = $hasPriorModerationSetting
            ? $this->em->transactional(
                func: fn (): array => [
                    'publishedPendingProposals' => $this->updateCollectStep(
                        collectStep: $collectStep,
                        data: $data,
                        confirmPublishPendingProposals: $confirmPublishPendingProposals,
                        moderator: $viewer,
                        lockCollectStep: true
                    ),
                ]
            )
            : ['publishedPendingProposals' => $this->updateCollectStep(collectStep: $collectStep, data: $data, confirmPublishPendingProposals: $confirmPublishPendingProposals, moderator: $viewer)];
        $publishedPendingProposals = $publicationResult['publishedPendingProposals'];

        if ([] !== $publishedPendingProposals) {
            foreach ($publishedPendingProposals as $proposal) {
                $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal->getId());
            }
            $this->indexer->finishBulk();
            $this->proposalFormProposalsDataLoader->invalidate(form: $collectStep->getProposalForm());
            $this->invalidateParticipantsTotalCount(collectStep: $collectStep, publishedPendingProposals: $publishedPendingProposals);
            foreach ($publishedPendingProposals as $proposal) {
                $this->proposalNotifier->onModerationPublication(proposal: $proposal);
            }
        }

        $this->actionLogger->logGraphQLMutation(
            user: $viewer,
            actionType: LogActionType::CREATE === $operationType ? LogActionType::CREATE : LogActionType::EDIT,
            description: sprintf('l\'étape %s du projet %s', $collectStep->getTitle(), $collectStep->getProject()->getTitle()),
            entityType: CollectStep::class,
            entityId: $collectStep->getId()
        );

        return [
            'collectStep' => $collectStep,
            'proposalStepSplitViewWasDisabled' => $this->proposalStepSplitViewService->proposalStepSplitViewWasDisabled(step: $collectStep, data: $data),
        ];
    }

    public function isGranted(string $collectStepId, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        $collectStep = $this->getCollectStep(collectStepId: $collectStepId, viewer: $viewer);
        $project = $collectStep->getProject();

        return $this->authorizationChecker->isGranted(
            ProjectVoter::EDIT,
            $project
        );
    }

    public function canChangePriorModeration(CollectStep $collectStep): bool
    {
        return $this->authorizationChecker->isGranted(ProjectVoter::CHANGE_PRIOR_MODERATION, $collectStep->getProject());
    }

    public function getCollectStep(string $collectStepId, User $viewer): CollectStep
    {
        $collectStep = $this->globalIdResolver->resolve(uuidOrGlobalId: $collectStepId, userOrAnon: $viewer);
        if (!$collectStep instanceof CollectStep) {
            throw new UserError(message: "Given collectStep id : {$collectStepId} is not valid");
        }

        return $collectStep;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<Proposal>
     */
    private function updateCollectStep(
        CollectStep $collectStep,
        array $data,
        ?bool $confirmPublishPendingProposals,
        User $moderator,
        bool $lockCollectStep = false
    ): array {
        if ($lockCollectStep) {
            $this->em->refresh($collectStep, LockMode::PESSIMISTIC_WRITE);
        }

        if (
            isset($data['isProposalModerationEnabled'])
            && (bool) $collectStep->isProposalModerationEnabled() !== $data['isProposalModerationEnabled']
            && !$this->authorizationChecker->isGranted(ProjectVoter::CHANGE_PRIOR_MODERATION, $collectStep->getProject())
        ) {
            throw new UserError(message: 'Access denied.');
        }

        $previousStartAt = $collectStep->getStartAt()?->format(format: 'Y-m-d H:i:s');
        $previousEndAt = $collectStep->getEndAt()?->format(format: 'Y-m-d H:i:s');

        $pendingProposals = [];
        if (
            $collectStep->isProposalModerationEnabled()
            && false === ($data['isProposalModerationEnabled'] ?? null)
        ) {
            $pendingProposals = $this->findPendingPriorModerationProposals(collectStep: $collectStep, lock: $lockCollectStep);
            if ([] !== $pendingProposals && true !== $confirmPublishPendingProposals) {
                throw new UserError(message: 'admin.collect-step.prior-moderation.confirm-publish-pending-required');
            }
        }

        if (
            true === ($data['isVocalContributionEnabled'] ?? null)
            && !$collectStep->isVocalContributionEnabled()
            && !$this->toggleManager->isActive(name: Manager::vocal_contribution)
        ) {
            throw new UserError(message: 'Vocal contributions are disabled.');
        }

        $form = $this->formFactory->create(type: CollectStepFormType::class, data: $collectStep);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->synchronizeHubConsultationDates(collectStep: $collectStep, previousStartAt: $previousStartAt, previousEndAt: $previousEndAt);
        if ($collectStep->isVocalContributionEnabled()) {
            $this->collectStepRepository->disableVocalContributionExcept(collectStep: $collectStep);
        }

        foreach ($pendingProposals as $proposal) {
            $proposal
                ->setPublishedAt(publishedAt: new \DateTime())
                // Bulk publication is a moderation decision: it must invalidate stale decisions.
                ->setModeratedBy(moderatedBy: $moderator)
                ->setModeratedAt(moderatedAt: new \DateTime())
            ;
        }

        $this->em->flush();

        return $pendingProposals;
    }

    /**
     * @return list<Proposal>
     */
    private function findPendingPriorModerationProposals(CollectStep $collectStep, bool $lock): array
    {
        $proposalForm = $collectStep->getProposalForm();
        if (null === $proposalForm) {
            return [];
        }

        $query = $this->proposalRepository
            ->createQueryBuilder(alias: 'proposal')
            ->andWhere('proposal.proposalForm = :proposalForm')
            ->andWhere('proposal.requiresPriorModeration = true')
            ->andWhere('proposal.published = false')
            ->andWhere('proposal.draft = false')
            ->andWhere('proposal.trashedStatus IS NULL')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('proposal.isArchived = false')
            ->setParameter(key: 'proposalForm', value: $proposalForm)
            ->getQuery()
        ;

        if ($lock) {
            $query->setLockMode(lockMode: LockMode::PESSIMISTIC_WRITE);
        }

        return array_values(array: array_filter(
            array: $query->getResult(),
            callback: static fn (Proposal $proposal): bool => $proposal->isPendingPriorModerationDecision()
        ));
    }

    /**
     * @param list<Proposal> $publishedPendingProposals
     */
    private function invalidateParticipantsTotalCount(CollectStep $collectStep, array $publishedPendingProposals): void
    {
        $project = $collectStep->getProject();
        if (null === $project) {
            return;
        }

        foreach ($publishedPendingProposals as $proposal) {
            if (null !== $proposal->getParticipant()) {
                $this->participantsTotalCountCacheHandler->invalidateTotalCount(project: $project);

                return;
            }
        }
    }

    private function synchronizeHubConsultationDates(
        CollectStep $collectStep,
        ?string $previousStartAt,
        ?string $previousEndAt
    ): void {
        $project = $collectStep->getProject();
        $datesChanged = $previousStartAt !== $collectStep->getStartAt()?->format(format: 'Y-m-d H:i:s')
            || $previousEndAt !== $collectStep->getEndAt()?->format(format: 'Y-m-d H:i:s');
        if (
            !$datesChanged
            || null === $project
            || !$this->hubDocumentsStepGuard->isProtectedDocumentsProject(project: $project)
        ) {
            return;
        }

        $hubMetadata = $this->hubMetadataRepository->findOneByProject(project: $project);
        if (!$hubMetadata?->isEnabled() || !$hubMetadata->isComplete()) {
            return;
        }

        try {
            $this->hubApiGreenClient->updateConsultationDates(step: $collectStep, metadata: $hubMetadata);
        } catch (\RuntimeException $exception) {
            $this->logger->error(message: 'Hub API Green consultation dates update failed while updating a collect step.', context: [
                'stepId' => $collectStep->getId(),
                'exception' => $exception,
            ]);

            throw GraphQLException::fromString(
                message: 'La mise à jour des dates de consultation dans le Hub API Green a échoué. Réessayez.'
            );
        }
    }
}
