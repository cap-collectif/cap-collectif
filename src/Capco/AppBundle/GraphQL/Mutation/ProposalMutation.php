<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\DBAL\Enum\ProposalRevisionStateType;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\Entity\ProposalSocialNetworks;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\AppBundle\Form\ProposalAdminType;
use Capco\AppBundle\Form\ProposalEvaluersType;
use Capco\AppBundle\Form\ProposalNotationType;
use Capco\AppBundle\Form\ProposalProgressStepType;
use Capco\AppBundle\Form\ProposalType;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalLikersDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalAccessResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Message\ProposalModerationDecisionEmailMessage;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\SelectionRepository;
use Capco\AppBundle\Repository\StatusRepository;
use Capco\AppBundle\Security\ProposalVoter;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Service\ProposalWorkflowAuthentication;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\Error as GraphQLError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Error\UserErrors;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerAwareTrait;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;

class ProposalMutation extends CreateProposalMutation implements ContainerAwareInterface
{
    use ContainerAwareTrait;
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        LoggerInterface $logger,
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory,
        ProposalFormRepository $proposalFormRepository,
        RedisStorageHelper $redisStorageHelper,
        ProposalFormProposalsDataLoader $proposalFormProposalsDataLoader,
        Indexer $indexer,
        Manager $toggleManager,
        ResponsesFormatter $responsesFormatter,
        ProposalRepository $proposalRepository,
        Publisher $publisher,
        protected AuthorizationCheckerInterface $authorizationChecker,
        private readonly ProposalLikersDataLoader $proposalLikersDataLoader,
        ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        ViewerIsMeetingRequirementsResolver $viewerIsMeetingRequirementsResolver,
        ParticipantHelper $participantHelper,
        ParticipantRepository $participantRepository,
        ProjectParticipantsTotalCountCacheHandler $participantsTotalCountCacheHandler,
        TokenGeneratorInterface $tokenGenerator,
        private readonly ProposalAccessResolver $proposalAccessResolver,
        private readonly ParticipantAuthentication $participantAuthentication,
        private readonly ProposalWorkflowAuthentication $workflowAuthentication,
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct(
            logger: $logger,
            globalIdResolver: $globalIdResolver,
            em: $em,
            formFactory: $formFactory,
            proposalFormRepository: $proposalFormRepository,
            redisStorageHelper: $redisStorageHelper,
            proposalFormProposalsDataLoader: $proposalFormProposalsDataLoader,
            indexer: $indexer,
            toggleManager: $toggleManager,
            responsesFormatter: $responsesFormatter,
            proposalRepository: $proposalRepository,
            publisher: $publisher,
            participantIsMeetingRequirementsResolver: $participantIsMeetingRequirementsResolver,
            viewerIsMeetingRequirementsResolver: $viewerIsMeetingRequirementsResolver,
            participantHelper: $participantHelper,
            participantRepository: $participantRepository,
            participantsTotalCountCacheHandler: $participantsTotalCountCacheHandler,
            tokenGenerator: $tokenGenerator
        );
    }

    public function isGranted(string $id, ?User $viewer, string $accessType): bool
    {
        return $this->authorizationChecker->isGranted(
            $accessType,
            $this->getProposal(id: $id, viewer: $viewer)
        );
    }

    public function isGrantedFusion(array $ids, ?User $viewer, string $accessType): bool
    {
        $proposals = [];

        foreach ($ids as $key => $id) {
            $proposals[$key] = $this->getProposal(id: $id, viewer: $viewer);
        }

        return $this->authorizationChecker->isGranted($accessType, $proposals);
    }

    public function changeNotation(Argument $input, $user)
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();

        if (($values['estimation'] ?? 0) < 0) {
            throw new UserError(message: 'The proposal estimation must be zero or greater.');
        }

        /** @var Proposal $proposal */
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['proposalId'], userOrAnon: $user);
        unset($values['proposalId']);

        foreach ($values['likers'] ?? [] as $key => $userGlobalId) {
            $values['likers'][$key] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $userGlobalId)['id'];
        }

        $notation = new Proposal();
        $form = $this->formFactory->create(type: ProposalNotationType::class, data: $notation);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw new UserError(message: 'Input not valid : ' . $form->getErrors(deep: true, flatten: false));
        }

        if (\array_key_exists(key: 'estimation', array: $values)) {
            $proposal->setEstimation(estimation: $notation->getEstimation());
        }
        if (\array_key_exists(key: 'likers', array: $values)) {
            foreach ($proposal->getLikers() as $liker) {
                $proposal->removeLiker(liker: $liker);
            }
            foreach ($notation->getLikers() as $liker) {
                $proposal->addLiker(liker: $liker);
            }
        }

        $this->em->flush();
        $this->proposalLikersDataLoader->invalidate(proposal: $proposal);

        return ['proposal' => $proposal];
    }

    public function changeEvaluers(Argument $input, $user)
    {
        $values = $input->getArrayCopy();
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['proposalId'], userOrAnon: $user);

        unset($values['proposalId']);

        $form = $this->formFactory->create(type: ProposalEvaluersType::class, data: $proposal);
        $form->submit(submittedData: $values);

        if (!$form->isValid()) {
            throw new UserError(message: 'Input not valid : ' . $form->getErrors(deep: true, flatten: false));
        }

        $this->em->flush();

        return ['proposal' => $proposal];
    }

    public function changeFollowers(string $proposalId, $user)
    {
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user);

        if (!$proposal) {
            throw new UserError(message: 'Cant find the proposal');
        }

        $proposal->addFollower($user);
        $this->em->flush();

        return ['proposal' => $proposal];
    }

    public function changeProgressSteps(Argument $input, $user): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();

        /** @var Proposal $proposal */
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['proposalId'], userOrAnon: $user);
        if (!$proposal) {
            throw new UserError(message: sprintf('Unknown proposal with id "%s"', $values['proposalId']));
        }

        if ($proposal->isAwaitingEmailConfirmationForPriorModeration()) {
            throw new UserError(message: 'admin.proposal.moderation.awaiting-email-confirmation');
        }

        unset($values['proposalId']); // This only useful to retrieve the proposal

        $form = $this->formFactory->create(type: ProposalProgressStepType::class, data: $proposal);
        $form->submit(submittedData: $values);

        if (!$form->isValid()) {
            throw new UserError(message: 'Input not valid : ' . $form->getErrors(deep: true, flatten: false));
        }

        $this->em->flush();
        $this->invalidateCache(proposal: $proposal);

        return ['proposal' => $proposal];
    }

    /**
     * @return array{ proposal: Proposal }
     */
    public function changeCollectStatus(Argument $arguments, ?User $user = null): array
    {
        $this->formatInput(input: $arguments);
        $values = $arguments->getArrayCopy();
        $statusId = $values['statusId'] ?? null;
        $proposalId = $values['proposalId'] ?? null;

        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user);
        if (!$proposal instanceof Proposal) {
            throw new UserError(message: sprintf('Unknown proposal with id "%s"', $proposalId));
        }

        $status = null;
        if ($statusId) {
            $status = $this->container->get(id: StatusRepository::class)?->find($statusId);
        }
        $proposal->setStatus(status: $status);
        $this->em->flush();

        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::PROPOSAL_UPDATE_STATUS,
            message: new Message(
                body: json_encode(value: [
                    'proposalId' => $proposal->getId(),
                    'date' => new \DateTime(),
                ], flags: \JSON_THROW_ON_ERROR)
            )
        );

        $this->invalidateCache(proposal: $proposal);

        // Synchronously index
        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
        $this->indexer->finishBulk();

        return ['proposal' => $proposal];
    }

    public function changeSelectionStatus(
        string $proposalId,
        string $stepId,
        $user,
        ?string $statusId = null
    ): array {
        $proposalGlobalId = $proposalId;
        $proposalId = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $proposalId);
        $stepId = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $stepId);

        /** @var Selection $selection */
        $selection = $this->container->get(id: SelectionRepository::class)->findOneBy([
            'proposal' => \is_array(value: $proposalId) ? $proposalId['id'] : $proposalId,
            'selectionStep' => \is_array(value: $stepId) ? $stepId['id'] : $stepId,
        ]);

        if (!$selection) {
            throw new UserError(message: 'Cant find the selection');
        }

        $status = null;
        if ($statusId) {
            /** @var Status $status */
            $status = $this->container->get(id: StatusRepository::class)->find($statusId);
        }

        $selection->setStatus(status: $status);
        $this->em->flush();

        $proposal = $this->globalIdResolver->resolve(
            uuidOrGlobalId: \is_array(value: $proposalId) ? $proposalId['id'] : $proposalId,
            userOrAnon: $user
        );
        if (!$proposal instanceof Proposal) {
            throw new UserError(message: sprintf('Unknown proposal with id "%s"', $proposalGlobalId));
        }

        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::PROPOSAL_UPDATE_STATUS,
            message: new Message(
                body: json_encode(value: [
                    'proposalId' => $proposal->getId(),
                    'date' => new \DateTime(),
                ])
            )
        );

        $this->invalidateCache(proposal: $proposal);

        // Synchronously index
        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
        $this->indexer->finishBulk();

        return ['proposal' => $proposal];
    }

    public function unselectProposal(string $proposalId, string $stepId, $user): array
    {
        $proposalGlobalId = $proposalId;
        $proposalId = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $proposalId);
        $stepId = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $stepId);

        $selection = $this->container->get(id: SelectionRepository::class)->findOneBy([
            'proposal' => \is_array(value: $proposalId) ? $proposalId['id'] : $proposalId,
            'selectionStep' => \is_array(value: $stepId) ? $stepId['id'] : $stepId,
        ]);

        if (!$selection) {
            throw new UserError(message: 'Cant find the selection');
        }
        $this->em->remove($selection);
        $this->em->flush();

        $proposal = $this->globalIdResolver->resolve(
            uuidOrGlobalId: \is_array(value: $proposalId) ? $proposalId['id'] : $proposalId,
            userOrAnon: $user
        );
        if (!$proposal instanceof Proposal) {
            throw new UserError(message: sprintf('Unknown proposal with id "%s"', $proposalGlobalId));
        }

        $this->invalidateCache(proposal: $proposal);

        // Synchronously index
        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
        $this->indexer->finishBulk();

        return ['proposal' => $proposal];
    }

    public function selectProposal(
        string $proposalId,
        string $stepId,
        User $user,
        ?string $statusId = null
    ): array {
        $proposalGlobalId = $proposalId;
        $proposalId = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $proposalId);
        $stepId = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $stepId);

        $selection = $this->container->get(id: SelectionRepository::class)->findOneBy([
            'proposal' => \is_array(value: $proposalId) ? $proposalId['id'] : $proposalId,
            'selectionStep' => \is_array(value: $stepId) ? $stepId['id'] : $stepId,
        ]);
        if ($selection) {
            throw new UserError(message: 'Already selected');
        }

        $selectionStatus = null;

        if ($statusId) {
            $selectionStatus = $this->container->get(id: StatusRepository::class)->find($statusId);
        }

        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId['id'], userOrAnon: $user);
        if (!$proposal instanceof Proposal) {
            throw new UserError(message: sprintf('Unknown proposal with id "%s"', $proposalGlobalId));
        }
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId['id'], userOrAnon: $user);
        $selection = new Selection();
        $selection->setSelectionStep(selectionStep: $step);
        $selection->setStatus(status: $selectionStatus);
        $proposal->addSelection(selection: $selection);

        $this->em->persist($selection);
        $this->em->flush();

        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::PROPOSAL_UPDATE_STATUS,
            message: new Message(
                body: json_encode(value: [
                    'proposalId' => $proposal->getId(),
                    'date' => new \DateTime(),
                ])
            )
        );

        $this->invalidateCache(proposal: $proposal);

        // Synchronously index
        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
        $this->indexer->finishBulk();

        return ['proposal' => $proposal];
    }

    public function changePublicationStatus(Argument $values, $user): array
    {
        $this->formatInput(input: $values);
        if ($user && $user->isAdmin() && $this->em->getFilters()->isEnabled(name: 'softdeleted')) {
            // If user is an admin, we allow to retrieve deleted proposal
            $this->em->getFilters()->disable(name: 'softdeleted');
        }

        /** @var Proposal $proposal */
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['proposalId'], userOrAnon: $user);
        if (!$proposal) {
            throw new UserError(message: sprintf('Unknown proposal with id "%s"', $values['proposalId']));
        }

        // A deferred proposal has not entered the moderation workflow yet. No status
        // transition may make it public before its author confirms their email.
        if ($proposal->isAwaitingEmailConfirmationForPriorModeration()) {
            throw new UserError(message: 'admin.proposal.moderation.awaiting-email-confirmation');
        }

        if ($proposal->requiresPriorModeration() && ProposalPublicationStatus::MODERATED === $values['publicationStatus']) {
            throw new UserError(message: 'admin.proposal.moderation.invalid-initial-decision');
        }

        // A moderation decision is only the first transition from the pending state.
        // Later lifecycle operations on an accepted or refused proposal must preserve
        // the historic deletion behaviour and moderation audit.
        $isInitialModerationDecision = $proposal->requiresPriorModeration()
            && ProposalPublicationStatus::MODERATED === $proposal->getPublicationStatus()
            && null === $proposal->getModeratedAt();

        // The initial moderation decision has exactly three business outcomes:
        // publication, a visible refusal, or a refusal with hidden content.
        // Any other status would remove the proposal from the queue without a
        // decision or its audit trail.
        if (
            $isInitialModerationDecision
            && !\in_array(
                needle: $values['publicationStatus'],
                haystack: [
                    ProposalPublicationStatus::PUBLISHED,
                    ProposalPublicationStatus::TRASHED,
                    ProposalPublicationStatus::TRASHED_NOT_VISIBLE,
                ],
                strict: true
            )
        ) {
            throw new UserError(message: 'admin.proposal.moderation.invalid-initial-decision');
        }

        $isReasonRequired = ($isInitialModerationDecision || $proposal->getStep()?->isProposalModerationEnabled())
            && \in_array(needle: $values['publicationStatus'], haystack: [ProposalPublicationStatus::TRASHED, ProposalPublicationStatus::TRASHED_NOT_VISIBLE], strict: true);

        $isModerationDecision = $proposal->requiresPriorModeration()
            && \in_array(
                needle: $values['publicationStatus'],
                haystack: [
                    ProposalPublicationStatus::PUBLISHED,
                    ProposalPublicationStatus::TRASHED,
                    ProposalPublicationStatus::TRASHED_NOT_VISIBLE,
                ],
                strict: true
            );

        if ($isReasonRequired && '' === trim(string: (string) ($values['trashedReason'] ?? ''))) {
            throw new UserError(message: 'admin.proposal.moderation.reason-required');
        }

        $previousPublicationStatus = null;
        $shouldPublishCollectEmail = false;
        $applyDecision = function () use (
            &$proposal,
            &$previousPublicationStatus,
            &$shouldPublishCollectEmail,
            $values,
            $user,
            $isModerationDecision
        ): void {
            $previousPublicationStatus = $proposal->getPublicationStatus();

            switch ($values['publicationStatus']) {
                case ProposalPublicationStatus::TRASHED:
                    $proposal
                        ->setTrashedStatus(status: Trashable::STATUS_VISIBLE)
                        ->setTrashedReason($values['trashedReason'])
                        ->setDeletedAt(null)
                        ->setIsArchived(false)
                    ;

                    $this->auditModerationDecision(proposal: $proposal, user: $user, isModerationDecision: $isModerationDecision);

                    break;

                case ProposalPublicationStatus::PUBLISHED:
                    $wasDraft = $proposal->isDraft();

                    $proposal
                        ->setPublishedAt(publishedAt: new \DateTime())
                        ->setDraft(draft: false)
                        ->setTrashedStatus(status: null)
                        ->setDeletedAt(null)
                        ->setIsArchived(false)
                    ;

                    $this->auditModerationDecision(proposal: $proposal, user: $user, isModerationDecision: $isModerationDecision);

                    if ($wasDraft && $proposal->getConsentInternalCommunicationToken()) {
                        $shouldPublishCollectEmail = true;
                    }

                    break;

                case ProposalPublicationStatus::TRASHED_NOT_VISIBLE:
                    $proposal
                        ->setTrashedStatus(status: Trashable::STATUS_INVISIBLE)
                        ->setTrashedReason($values['trashedReason'])
                        ->setDeletedAt(null)
                        ->setIsArchived(false)
                    ;

                    $this->auditModerationDecision(proposal: $proposal, user: $user, isModerationDecision: $isModerationDecision);

                    break;

                case ProposalPublicationStatus::DRAFT:
                    $proposal
                        ->setDraft(draft: true)
                        ->setTrashedStatus(status: null)
                        ->setDeletedAt(null)
                        ->setIsArchived(false)
                    ;

                    break;

                case ProposalPublicationStatus::ARCHIVED:
                    $proposal
                        ->setIsArchived(isArchived: true)
                    ;

                    break;

                default:
                    break;
            }

            $this->em->flush();
        };

        if ($isModerationDecision) {
            if (!$values->offsetExists(offset: 'expectedModeratedAt')) {
                throw new UserError(message: 'admin.proposal.moderation.expected-moderated-at-required');
            }
            if ($isInitialModerationDecision && !$values->offsetExists(offset: 'expectedUpdatedAt')) {
                throw new UserError(message: 'admin.proposal.moderation.updated-since-displayed');
            }

            $this->em->transactional(func: function () use (&$proposal, $values, $applyDecision, $isInitialModerationDecision): void {
                $this->em->refresh($proposal, LockMode::PESSIMISTIC_WRITE);
                $expectedModeratedAt = $values['expectedModeratedAt'];
                $moderatedAt = $proposal->getModeratedAt();
                $expectedValue = null;
                if ($expectedModeratedAt instanceof \DateTimeInterface) {
                    $expectedValue = $expectedModeratedAt->format(format: 'U');
                } elseif (\is_string(value: $expectedModeratedAt) && '' !== $expectedModeratedAt) {
                    $expectedValue = (new \DateTime(datetime: $expectedModeratedAt))->format(format: 'U');
                }
                $moderatedValue = $moderatedAt?->format(format: 'U');

                if ($expectedValue !== $moderatedValue) {
                    throw new GraphQLError(
                        message: 'admin.proposal.moderation.already-moderated',
                        nodes: null,
                        source: null,
                        positions: [],
                        path: null,
                        previous: new UserError(message: 'admin.proposal.moderation.already-moderated'),
                        extensions: [
                            'moderatedBy' => $proposal->getModeratedBy()?->getUsername(),
                            'moderatedAt' => $moderatedAt?->format(format: \DATE_ATOM),
                        ]
                    );
                }

                if ($isInitialModerationDecision) {
                    $expectedUpdatedAt = $values['expectedUpdatedAt'];
                    $updatedAt = $proposal->getUpdatedAt();
                    $expectedUpdatedValue = null;
                    if ($expectedUpdatedAt instanceof \DateTimeInterface) {
                        $expectedUpdatedValue = $expectedUpdatedAt->format(format: 'U');
                    } elseif (\is_string(value: $expectedUpdatedAt) && '' !== $expectedUpdatedAt) {
                        $expectedUpdatedValue = (new \DateTime(datetime: $expectedUpdatedAt))->format(format: 'U');
                    }
                    $updatedValue = $updatedAt?->format(format: 'U');

                    if ($expectedUpdatedValue !== $updatedValue) {
                        throw new GraphQLError(
                            message: 'admin.proposal.moderation.updated-since-displayed',
                            nodes: null,
                            source: null,
                            positions: [],
                            path: null,
                            previous: new UserError(message: 'admin.proposal.moderation.updated-since-displayed'),
                            extensions: [
                                'updatedAt' => $updatedAt?->format(format: \DATE_ATOM),
                            ]
                        );
                    }
                }

                $applyDecision();
            });
        } else {
            $applyDecision();
        }

        if ($shouldPublishCollectEmail) {
            $data = ['proposalId' => $proposal->getId()];
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_COLLECT_EMAIL_PUBLISHED,
                message: new Message(body: json_encode(value: $data, flags: \JSON_THROW_ON_ERROR))
            );
        }

        $decisionChanged = $isModerationDecision
            && \in_array(needle: $previousPublicationStatus, haystack: [
                ProposalPublicationStatus::MODERATED,
                ProposalPublicationStatus::PUBLISHED,
                ProposalPublicationStatus::TRASHED,
                ProposalPublicationStatus::TRASHED_NOT_VISIBLE,
            ], strict: true)
            && $previousPublicationStatus !== $values['publicationStatus'];
        if ($decisionChanged) {
            $this->messageBus->dispatch(message: new ProposalModerationDecisionEmailMessage(
                proposalId: $proposal->getId(),
                publicationStatus: $values['publicationStatus'],
                reason: $values['trashedReason'] ?? null,
            ));
        }

        $this->invalidateCache(proposal: $proposal);

        // Synchronously index
        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
        $this->indexer->finishBulk();

        return ['proposal' => $proposal];
    }

    public function changeContent(Argument $input, ?User $viewer = null): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();
        $publishRequested = false === ($values['draft'] ?? null);
        $emailToken = $values['emailToken'] ?? null;
        $participantToken = $values['participantToken'] ?? null;
        if ($participantToken) {
            $participantToken = base64_decode(string: (string) $participantToken);
        }

        /** @var Proposal $proposal */
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['id'], userOrAnon: $viewer);
        if (!$proposal && !$viewer && $emailToken) {
            $candidate = $this->globalIdResolver->resolve(uuidOrGlobalId: $values['id'], userOrAnon: null, context: new \ArrayObject(array: ['disable_acl' => true]));
            if ($candidate instanceof Proposal && !$candidate->isDeleted() && $candidate->getEmailToken() && hash_equals(known_string: $candidate->getEmailToken(), user_string: $emailToken)) {
                $proposal = $candidate;
            }
        }

        if (!$proposal) {
            $error = sprintf('Unknown proposal with id "%s"', $values['id']);
            $this->logger->error(message: $error);

            throw new UserError(message: $error);
        }

        $proposalForm = $proposal->getProposalForm();
        $proposalParticipant = null;

        ['canEdit' => $canEdit] = $this->proposalAccessResolver->__invoke(proposal: $proposal, args: new Argument(rawArguments: [
            'participantToken' => $participantToken,
            'emailToken' => $emailToken,
        ]), viewer: $viewer);

        if (!$canEdit) {
            throw new UserError(message: "Can't edit proposal");
        }

        if (!$viewer) {
            $missingTokens = !$emailToken && !$participantToken;

            if ($missingTokens) {
                return [
                    'userErrors' => [
                        [
                            'message' => 'Authentication is required to update a proposal, '
                                . 'or you must provide a token that matches the proposal’s participant token or email token.',
                        ],
                    ],
                    'shouldTriggerWorkflow' => false,
                ];
            }

            /** @var ?Participant $proposalParticipant */
            $proposalParticipant = $proposal->getParticipant();
            $validParticipantToken = $participantToken && $participantToken === $proposalParticipant?->getToken();
            $validEmailToken = $emailToken && $emailToken === $proposal->getEmailToken();
            if (!$validParticipantToken && !$validEmailToken) {
                return [
                    'userErrors' => [
                        [
                            'message' => 'The provided token does not match the proposal’s participant token or email token.',
                        ],
                    ],
                    'shouldTriggerWorkflow' => false,
                ];
            }
        }

        $canChangeNotation = $viewer && $this->authorizationChecker->isGranted(
            attribute: ProposalVoter::CHANGE_PROPOSAL_NOTATION,
            subject: $proposal
        );
        if (!$canChangeNotation) {
            unset($values['estimation'], $values['likers']);
        } else {
            if (($values['estimation'] ?? 0) < 0) {
                throw new UserErrors(errors: ['The proposal estimation must be zero or greater.']);
            }

            foreach ($values['likers'] ?? [] as $key => $userGlobalId) {
                $values['likers'][$key] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $userGlobalId)['id'];
            }
        }

        $formType = $canChangeNotation ? ProposalAdminType::class : ProposalType::class;
        $shouldTriggerWorkflow = $this->getShouldTriggerWorkflow(proposalForm: $proposalForm, contributor: $viewer ?? $proposalParticipant);

        // Save the previous draft status to send the good notif.
        $wasDraft = $proposal->isDraft();
        $previousContent = !$viewer && $proposalParticipant ? $this->proposalContent(proposal: $proposal) : null;

        $proposalRevisionsEnabled = $this->toggleManager->isActive(name: Manager::proposal_revisions);
        // catch all revisions with state pending or expired
        $revisions = $proposalRevisionsEnabled
            ? $proposal
                ->getRevisions()
                ->filter(
                    p: fn (ProposalRevision $revision) => ProposalRevisionStateType::REVISED
                        !== $revision->getState()
                )
            : [];
        $wasInRevision = $proposalRevisionsEnabled && $proposal->isInRevision();

        $author = $proposalParticipant ?? $proposal->getAuthor();

        unset($values['participantToken'], $values['emailToken'], $values['id']);

        $draft = false;
        $now = new \DateTime();

        $save = function () use ($proposal, $proposalForm, $proposalParticipant, $author, $viewer, $formType, $wasDraft, $publishRequested, $proposalRevisionsEnabled, $revisions, $now, $previousContent, &$shouldTriggerWorkflow, &$values, &$draft): void {
            if ($wasDraft && $publishRequested && null === $proposal->getModeratedAt()) {
                $step = $proposal->getStep();
                if ($step) {
                    $this->em->refresh($step, LockMode::PESSIMISTIC_WRITE);
                    $proposal->setRequiresPriorModeration(requiresPriorModeration: $step->isProposalModerationEnabled());
                }
            }

            $this->shouldBeDraft(proposal: $proposal, author: $author, values: $values, wasDraft: $wasDraft, draft: $draft);

            $values = $this->fixValues(values: $values, proposalForm: $proposalForm);
            $values = $this::hydrateSocialNetworks(values: $values, proposal: $proposal, proposalForm: $proposalForm);
            $this->linkProposalAuthorToResponses(author: $author, values: $values);

            /** @var Form $form */
            // delete field siret and rna from form ?
            $form = $this->formFactory->create(type: $formType, data: $proposal, options: [
                'proposalForm' => $proposalForm,
                'validation_groups' => [$draft ? 'ProposalDraft' : 'Default'],
            ]);

            // Handle author/participant update directly with entity setters (admin only)
            $authorEntity = null;
            if ($viewer?->isAdmin() && isset($values['author'])) {
                $authorId = $values['author'];
                $decodedAuthor = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $authorId);

                if (isset($decodedAuthor['type'])) {
                    // Resolve the actual entity
                    $authorEntity = $this->globalIdResolver->resolve(uuidOrGlobalId: $authorId, userOrAnon: $viewer);

                    if (!$authorEntity) {
                        throw new UserError(message: sprintf('Unknown author with id "%s"', $authorId));
                    }
                }

                // Remove from form values - we'll handle it manually
                unset($values['author']);
            }

            if (!$viewer?->isAdmin()) {
                if (isset($values['author'])) {
                    $error = 'Only a user with role ROLE_ADMIN can update an author.';
                    $this->logger->error(message: $error);
                    unset($values['author']);
                }
            }

            // Remove author and participant from form since we handle them manually
            $form->remove(name: 'author');
            $form->remove(name: 'participant');

            $this->logger->info(message: __METHOD__ . ' : ' . var_export(value: $values, return: true));
            $form->submit(submittedData: $values, clearMissing: false);

            if (!$form->isValid()) {
                $this->handleErrors(form: $form);
            }

            // Apply author/participant update using setContributor
            // It automatically handles both User and Participant types with mutual exclusivity
            if ($authorEntity instanceof ContributorInterface) {
                $proposal->setContributor(contributor: $authorEntity);
            }

            if ($viewer === $author) {
                $proposal->setUpdatedAt(updatedAt: $now);

                if ($proposalRevisionsEnabled) {
                    // set all revision (in pending or expired) with state revised
                    /** @var ProposalRevision $revision */
                    foreach ($revisions as $revision) {
                        $revision->setRevisedAt(revisedAt: $now);
                        $revision->setState(state: ProposalRevisionStateType::REVISED);
                    }
                }
            }

            if (!$viewer && $proposalParticipant && !$proposal->isDraft()) {
                $step = $proposalForm->getStep();
                $requirementsMet = $step && ($this->participantIsMeetingRequirementsResolver)(
                    participant: $proposalParticipant,
                    args: new Argument(rawArguments: ['stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId())])
                );
                if ($wasDraft && !$requirementsMet) {
                    $proposal->setMissingRequirementsStatus();
                    $shouldTriggerWorkflow = true;
                }
                if ($wasDraft && $requirementsMet && $this->participantAuthentication->getParticipant()?->getId() === $proposalParticipant->getId()) {
                    $proposal->setCompletedStatus();
                }
                if (
                    $requirementsMet && ContributionCompletionStatus::COMPLETED === $proposal->getCompletionStatus()
                    && ($wasDraft || $previousContent !== $this->proposalContent(proposal: $proposal))
                ) {
                    $proposalParticipant->recordValidatedParticipation();
                }
            }

            $proposal->setUpdateAuthor(updateAuthor: $viewer);
            $this->em->flush();
        };

        if ($wasDraft && $publishRequested && null === $proposal->getModeratedAt()) {
            $this->em->transactional(func: $save);
        } else {
            $save();
        }

        $messageData = ['proposalId' => $proposal->getId()];
        if ($wasDraft && !$proposal->isDraft()) {
            $proposalQueue = CapcoAppBundleMessagesTypes::PROPOSAL_CREATE;
            $sendNotification = true;
        } elseif ($wasInRevision) {
            $proposalQueue = CapcoAppBundleMessagesTypes::PROPOSAL_REVISION_REVISE;
            $messageData['date'] = $now->format(format: 'Y-m-d H:i:s');
            $sendNotification = true;
        } else {
            $sendNotification = !($proposal->viewerIsAdminOrOwner(viewer: $viewer) && $author !== $viewer);
            $proposalQueue = CapcoAppBundleMessagesTypes::PROPOSAL_UPDATE;
            $messageData['date'] = $proposal->getLastModifiedAt()
                ? $proposal->getLastModifiedAt()->format(format: 'Y-m-d H:i:s')
                : $now->format(format: 'Y-m-d H:i:s');
        }
        if ($sendNotification && (!$proposal->isWaitingForPriorModeration() || ($wasDraft && $proposal->isPendingPriorModerationDecision()))) {
            $this->publisher->publish(messageType: $proposalQueue, message: new Message(body: json_encode(value: $messageData)));
        }
        if (isset($values['likers'])) {
            $this->proposalLikersDataLoader->invalidate(proposal: $proposal);
        }

        $this->invalidateCache(proposal: $proposal);

        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
        $this->indexer->finishBulk();

        $participantAuthenticationRequired = !$viewer
            && $proposalParticipant
            && $publishRequested
            && ($shouldTriggerWorkflow || ContributionCompletionStatus::MISSING_REQUIREMENTS === $proposal->getCompletionStatus())
            && $this->participantAuthentication->getParticipant()?->getId() !== $proposalParticipant->getId();
        if ($participantAuthenticationRequired) {
            $this->workflowAuthentication->request(proposal: $proposal);
        }

        return ['proposal' => $proposal, 'shouldTriggerWorkflow' => $shouldTriggerWorkflow, 'participantAuthenticationRequired' => $participantAuthenticationRequired];
    }

    /** TODO use social networks validator */
    public static function hydrateSocialNetworks(
        array $values,
        Proposal $proposal,
        ProposalForm $proposalForm,
        bool $create = false,
        $unsetValue = true
    ): array {
        $socialNetworks
            = !$create && $proposal->getProposalSocialNetworks()
                ? $proposal->getProposalSocialNetworks()
                : (new ProposalSocialNetworks())->setProposal(proposal: $proposal);

        $proposal->setProposalSocialNetworks(proposalSocialNetworks: $socialNetworks);
        if ($proposalForm->isUsingWebPage()) {
            if (empty($values['webPageUrl'])) {
                $socialNetworks->setWebPageUrl(webPageUrl: null);
            } elseif (
                !empty($values['webPageUrl'])
                && filter_var(value: $values['webPageUrl'], filter: \FILTER_VALIDATE_URL)
            ) {
                $socialNetworks->setWebPageUrl(webPageUrl: $values['webPageUrl']);
            }
        }
        if ($proposalForm->isUsingFacebook()) {
            if (empty($values['facebookUrl'])) {
                $socialNetworks->setFacebookUrl(facebookUrl: null);
            } elseif (
                !empty($values['facebookUrl'])
                && filter_var(value: $values['facebookUrl'], filter: \FILTER_VALIDATE_URL)
            ) {
                $socialNetworks->setFacebookUrl(facebookUrl: $values['facebookUrl']);
            }
        }
        if ($proposalForm->isUsingTwitter()) {
            if (empty($values['twitterUrl'])) {
                $socialNetworks->setTwitterUrl(twitterUrl: null);
            } elseif (
                !empty($values['twitterUrl'])
                && filter_var(value: $values['twitterUrl'], filter: \FILTER_VALIDATE_URL)
            ) {
                $socialNetworks->setTwitterUrl(twitterUrl: $values['twitterUrl']);
            }
        }
        if ($proposalForm->isUsingInstagram()) {
            if (empty($values['instagramUrl'])) {
                $socialNetworks->setInstagramUrl(instagramUrl: null);
            } elseif (
                !empty($values['instagramUrl'])
                && filter_var(value: $values['instagramUrl'], filter: \FILTER_VALIDATE_URL)
            ) {
                $socialNetworks->setInstagramUrl(instagramUrl: $values['instagramUrl']);
            }
        }
        if ($proposalForm->isUsingLinkedIn()) {
            if (empty($values['linkedInUrl'])) {
                $socialNetworks->setLinkedInUrl(linkedInUrl: null);
            } elseif (
                !empty($values['linkedInUrl'])
                && filter_var(value: $values['linkedInUrl'], filter: \FILTER_VALIDATE_URL)
            ) {
                $socialNetworks->setLinkedInUrl(linkedInUrl: $values['linkedInUrl']);
            }
        }
        if ($proposalForm->isUsingYoutube()) {
            if (empty($values['youtubeUrl'])) {
                $socialNetworks->setYoutubeUrl(youtubeUrl: null);
            } elseif (
                !empty($values['youtubeUrl'])
                && filter_var(value: $values['youtubeUrl'], filter: \FILTER_VALIDATE_URL)
            ) {
                $socialNetworks->setYoutubeUrl(youtubeUrl: $values['youtubeUrl']);
            }
        }

        if ($unsetValue) {
            unset(
                $values['webPageUrl'],
                $values['facebookUrl'],
                $values['twitterUrl'],
                $values['instagramUrl'],
                $values['linkedInUrl'],
                $values['youtubeUrl']
            );
        }

        return $values;
    }

    public function invalidateCache(Proposal $proposal): void
    {
        $cacheDriver = $this->em->getConfiguration()->getResultCacheImpl();
        $cacheDriver->delete(id: ProposalRepository::getOneBySlugCacheKey(id: $proposal->getSlug()));
    }

    private function auditModerationDecision(
        Proposal $proposal,
        ?User $user,
        bool $isModerationDecision
    ): void {
        if ($isModerationDecision && $user instanceof User) {
            $moderatedAt = new \DateTime();
            $previousModeratedAt = $proposal->getModeratedAt();
            if (
                $previousModeratedAt
                && (int) $moderatedAt->format(format: 'U') <= (int) $previousModeratedAt->format(format: 'U')
            ) {
                $moderatedAt = (new \DateTime(datetime: $previousModeratedAt->format(format: 'c')))->modify(modifier: '+1 second');
            }

            $proposal
                ->setModeratedBy(moderatedBy: $user)
                ->setModeratedAt(moderatedAt: $moderatedAt)
            ;
        }
    }

    private function shouldBeDraft(
        Proposal $proposal,
        Author $author,
        array &$values,
        bool $wasDraft,
        bool &$draft
    ): void {
        if (isset($values['draft'])) {
            if ($wasDraft) {
                $draft = $values['draft'];
                if (!$draft) {
                    if ($author && $author->isEmailConfirmed() && !$proposal->requiresPriorModeration()) {
                        $proposal->setPublishedAt(publishedAt: new \DateTime());
                    }
                    $proposal->setDraft(draft: false);
                }
            }
            unset($values['draft']);
        }
    }

    /** @return list<mixed> */
    private function proposalContent(Proposal $proposal): array
    {
        $socialNetworks = $proposal->getProposalSocialNetworks();

        return [
            $proposal->getTitle(),
            $proposal->getSummary(),
            $proposal->getBody(),
            $proposal->getTheme()?->getId(),
            $proposal->getCategory()?->getId(),
            $proposal->getDistrict()?->getId(),
            $proposal->getAddress(),
            $proposal->getMedia()?->getId(),
            $proposal->getEstimation(),
            $socialNetworks?->getWebPageUrl(),
            $socialNetworks?->getFacebookUrl(),
            $socialNetworks?->getTwitterUrl(),
            $socialNetworks?->getInstagramUrl(),
            $socialNetworks?->getLinkedInUrl(),
            $socialNetworks?->getYoutubeUrl(),
            ResponsesFormatter::contents(responses: $proposal->getResponses()),
        ];
    }

    private function getProposal(string $id, ?User $viewer): ?Proposal
    {
        return $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);
    }

    private function getShouldTriggerWorkflow(ProposalForm $proposalForm, ContributorInterface $contributor): bool
    {
        $consentInternalCommunication = $contributor->isConsentInternalCommunication();
        $username = $contributor->getUsername();
        $proposalCount = $this->proposalRepository->getProposalCountByStepAndContributor(step: $proposalForm->getStep(), contributor: $contributor);

        return (!$consentInternalCommunication || !$username) && 1 === $proposalCount;
    }
}
