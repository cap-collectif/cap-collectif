<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Interfaces\FollowerNotifiedOfInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Form\ProposalType;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Error\UserErrors;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;

class CreateProposalMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        protected LoggerInterface $logger,
        protected GlobalIdResolver $globalIdResolver,
        protected EntityManagerInterface $em,
        protected FormFactoryInterface $formFactory,
        protected ProposalFormRepository $proposalFormRepository,
        protected RedisStorageHelper $redisStorageHelper,
        protected ProposalFormProposalsDataLoader $proposalFormProposalsDataLoader,
        protected Indexer $indexer,
        protected Manager $toggleManager,
        protected ResponsesFormatter $responsesFormatter,
        protected ProposalRepository $proposalRepository,
        protected Publisher $publisher,
        protected readonly ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        protected readonly ViewerIsMeetingRequirementsResolver $viewerIsMeetingRequirementsResolver,
        protected readonly ParticipantHelper $participantHelper,
        protected readonly ParticipantRepository $participantRepository,
        protected readonly ProjectParticipantsTotalCountCacheHandler $participantsTotalCountCacheHandler,
        protected readonly TokenGeneratorInterface $tokenGenerator,
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws \JsonException
     */
    public function __invoke(Argument $input, ?User $user = null): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();

        $participantToken = $values['participantToken'] ?? null;
        $contributor = $user ?: $this->participantHelper->getOrCreateParticipant(token: $participantToken);

        $proposalForm = $this->getProposalForm(values: $values, contributor: $contributor);
        $stepId = $proposalForm->getStep()?->getId();
        $argsRequirements = new Argument(rawArguments: ['stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $stepId)]);
        if ($contributor instanceof User) {
            $isViewerMeetingRequirementsOrIsParticipantMeetingRequirements = $this->viewerIsMeetingRequirementsResolver->__invoke(
                args: $argsRequirements,
                viewer: $contributor
            );
        } else {
            $isViewerMeetingRequirementsOrIsParticipantMeetingRequirements = $this->participantIsMeetingRequirementsResolver->__invoke(
                participant: $contributor,
                args: $argsRequirements
            );
        }

        if (isset($values['participantToken'])) {
            unset($values['participantToken']);
        }

        unset($values['proposalFormId']); // This only useful to retrieve the proposalForm
        $draft = false;
        if (isset($values['draft'])) {
            $draft = $values['draft'];
            unset($values['draft']);
        }

        if (
            \count(
                value: $this->proposalRepository->findCreatedSinceIntervalByAuthor(
                    author: $contributor,
                    interval: 'PT1M',
                    authorField: $contributor instanceof User ? 'author' : 'participant'
                )
            ) >= 2
        ) {
            $this->logger->error(message: 'You contributed too many times.');
            $error = ['message' => 'You contributed too many times.'];

            return ['argument' => null, 'argumentEdge' => null, 'userErrors' => [$error], 'shouldTriggerWorkflow' => false];
        }

        [$proposal, $project, $hasAlreadyParticipatedInThisProject, $shouldTriggerWorkflow] = $this->em->transactional(
            func: function () use (
                $proposalForm,
                $values,
                $draft,
                $contributor,
                $isViewerMeetingRequirementsOrIsParticipantMeetingRequirements
            ): array {
                $step = $proposalForm->getStep();
                if ($step instanceof CollectStep) {
                    $this->em->refresh($step, LockMode::PESSIMISTIC_WRITE);
                }

                $proposal = $this->createAndIndexProposal(
                    values: $values,
                    proposalForm: $proposalForm,
                    draft: $draft,
                    formType: ProposalType::class,
                    contributor: $contributor
                );
                $shouldTriggerWorkflow = null;
                if (!$isViewerMeetingRequirementsOrIsParticipantMeetingRequirements) {
                    $proposal->setMissingRequirementsStatus();
                    $shouldTriggerWorkflow = true;
                } else {
                    $proposal->setCompletedStatus();
                }

                if ($contributor instanceof Participant) {
                    $contributor->setLastContributedAt(lastContributedAt: new \DateTime());
                }

                $project = $step?->getProject();
                $hasAlreadyParticipatedInThisProject = true;
                if ($contributor instanceof Participant && $project) {
                    $hasAlreadyParticipatedInThisProject = $this->participantRepository
                        ->findWithContributionsByProjectAndParticipant(project: $project, participant: $contributor)
                    ;
                }

                $this->em->flush();

                return [$proposal, $project, $hasAlreadyParticipatedInThisProject, $shouldTriggerWorkflow];
            }
        );

        if ($contributor instanceof Participant && !$proposal->isDraft() && $isViewerMeetingRequirementsOrIsParticipantMeetingRequirements) {
            $contributor->recordValidatedParticipation();
        }
        $this->indexProposal(proposal: $proposal, proposalForm: $proposalForm);

        if (
            $contributor instanceof Participant
            && $project
            && !$draft
            && !$proposal->requiresPriorModeration()
        ) {
            $this->participantsTotalCountCacheHandler->incrementTotalCount(
                project: $project,
                conditionCallBack: fn ($cachedItem) => $cachedItem->isHit()
                    && $isViewerMeetingRequirementsOrIsParticipantMeetingRequirements
                    && !$hasAlreadyParticipatedInThisProject
            );
        }

        $shouldTriggerWorkflow ??= $this->getShouldTriggerWorkflow(proposalForm: $proposalForm, contributor: $contributor);

        $messageBody = json_encode(value: ['proposalId' => $proposal->getId()]);
        if (false === $messageBody) {
            throw new UserError(message: 'Could not encode proposalId.');
        }

        if (!$draft && false === $shouldTriggerWorkflow && !$proposal->isAwaitingEmailConfirmationForPriorModeration()) {
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
                message: new Message(body: $messageBody)
            );
        }

        $participantToken = $contributor instanceof Participant ? $contributor->getToken() : null;

        return ['proposal' => $proposal, 'participantToken' => $participantToken, 'shouldTriggerWorkflow' => $shouldTriggerWorkflow];
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function getProposalForm(array $values, ?ContributorInterface $contributor = null): ProposalForm
    {
        /** @var null|ProposalForm $proposalForm */
        $proposalForm = $this->proposalFormRepository->find(id: $values['proposalFormId']);
        if (null === $proposalForm) {
            $error = sprintf('Unknown proposalForm with id "%s"', $values['proposalFormId']);
            $this->logger->error(message: $error);

            throw new UserError(message: $error);
        }

        /** @var ContributorInterface $contributor */
        if (!$this->canContributeToStep(contributor: $contributor, proposalForm: $proposalForm)) {
            throw new UserError(message: 'You can no longer contribute to this collect step.');
        }

        return $proposalForm;
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function createAndIndexProposal(
        array $values,
        ProposalForm $proposalForm,
        bool $draft,
        string $formType,
        ContributorInterface $contributor
    ): Proposal {
        $values = $this->fixValues(values: $values, proposalForm: $proposalForm);
        $proposal = new Proposal();
        $follower = null;
        if ($contributor instanceof User) {
            $follower = new Follower();
            $follower->setUser(user: $contributor);
            $follower->setProposal(proposal: $proposal);
            $follower->setNotifiedOf(notifiedOf: FollowerNotifiedOfInterface::ALL);
        }

        if ($contributor instanceof Participant) {
            $values['participant'] = $contributor;
        }

        $proposal
            ->setDraft(draft: $draft)
            ->setAuthor(author: $contributor)
            ->setEmailToken(emailToken: $this->tokenGenerator->generateToken())
            ->setProposalForm(proposalForm: $proposalForm)
            ->setRequiresPriorModeration(
                requiresPriorModeration: $proposal->getStep()
                && $proposal->getStep()->isProposalModerationEnabled()
            )
        ;

        if ($contributor instanceof User) {
            $proposal->addFollower(follower: $follower);
        }

        if (
            isset($values['publishedAt'])
            && !$proposal->requiresPriorModeration()
        ) {
            $publishedAt
                = $values['publishedAt'] instanceof \DateTime
                    ? $values['publishedAt']
                    : new \DateTime(datetime: $values['publishedAt']);
            unset($values['publishedAt']);
            $proposal->setPublishedAt(publishedAt: $publishedAt);
        } elseif (isset($values['publishedAt'])) {
            unset($values['publishedAt']);
        }

        if (
            $proposalForm->getStep()
            && ($defaultStatus = $proposalForm->getStep()->getDefaultStatus())
        ) {
            $proposal->setStatus(status: $defaultStatus);
        }

        $values = ProposalMutation::hydrateSocialNetworks(values: $values, proposal: $proposal, proposalForm: $proposalForm, create: true);
        if ($contributor instanceof Author) {
            $this->linkProposalAuthorToResponses(author: $contributor, values: $values);
        }

        $form = $this->formFactory->create(type: $formType, data: $proposal, options: [
            'proposalForm' => $proposalForm,
            'validation_groups' => [$draft ? 'ProposalDraft' : 'Default'],
        ]);

        $this->logger->info(message: __METHOD__ . json_encode(value: $values, flags: \JSON_THROW_ON_ERROR));
        $form->submit(submittedData: $values);

        if (!$form->isValid()) {
            $this->handleErrors(form: $form);
        }
        if ($contributor instanceof User) {
            $this->em->persist($follower);
        }
        $this->em->persist($proposal);
        if ($contributor instanceof User) {
            $this->redisStorageHelper->recomputeUserCounters(user: $contributor);
        }

        return $proposal;
    }

    protected function indexProposal(Proposal $proposal, ProposalForm $proposalForm): void
    {
        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $proposal), identifier: $proposal->getId());
        $this->indexer->finishBulk();
        $this->proposalFormProposalsDataLoader->invalidate(form: $proposalForm);
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function fixValues(array $values, ProposalForm $proposalForm): array
    {
        if (
            isset($values['theme'])
            && (!$this->toggleManager->isActive(name: 'themes') || !$proposalForm->isUsingThemes())
        ) {
            unset($values['theme']);
        }

        if (isset($values['category']) && !$proposalForm->isUsingCategories()) {
            unset($values['category']);
        }

        if (
            isset($values['districts'])
            && (!$this->toggleManager->isActive(name: 'districts') || !$proposalForm->isUsingDistrict())
        ) {
            unset($values['district']);
        }

        if (isset($values['address']) && !$proposalForm->getUsingAddress()) {
            unset($values['address']);
        }

        if (isset($values['responses'])) {
            $values['responses'] = $this->responsesFormatter->format(responses: $values['responses']);
        }

        return $values;
    }

    /**
     * @param FormInterface<Proposal> $form
     *
     * @throws UserErrors
     */
    protected function handleErrors(FormInterface $form): void
    {
        $errors = [];
        foreach ($form->getErrors(deep: true) as $error) {
            $this->logger->error(message: __METHOD__ . ' : ' . $error->getMessage());
            $this->logger->error(
                message: sprintf(
                    '%s : %s Extra data: %s',
                    __METHOD__,
                    $form->getName(),
                    implode(separator: '', array: $form->getExtraData())
                )
            );
            $errors[] = (string) $error->getMessage();
        }
        if (!empty($errors)) {
            throw new UserErrors(errors: $errors);
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function linkProposalAuthorToResponses(Author $author, array &$values): void
    {
        $contributorKey = $author instanceof Participant ? 'participant' : 'user';

        if (isset($values['responses'])) {
            foreach ($values['responses'] as $key => $ignored) {
                $values['responses'][$key][$contributorKey] = $author->getId();
            }
        }
    }

    private function canContributeToStep(ContributorInterface $contributor, ProposalForm $proposalForm): bool
    {
        return match (true) {
            $contributor instanceof Participant => $proposalForm->getStep()?->isOpen() ?? false,
            $contributor instanceof User => $proposalForm->canContribute(user: $contributor) || $contributor->isAdmin(),
            default => false,
        };
    }

    private function getShouldTriggerWorkflow(ProposalForm $proposalForm, ContributorInterface $contributor): bool
    {
        $consentInternalCommunication = $contributor->isConsentInternalCommunication();
        $username = $contributor->getUsername();
        $proposalCount = $this->proposalRepository->getProposalCountByStepAndContributor(step: $proposalForm->getStep(), contributor: $contributor);

        return (!$consentInternalCommunication || !$username) && 1 === $proposalCount;
    }
}
