<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Entity\OfficialResponseAuthor;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalDecision;
use Capco\AppBundle\Enum\ProposalStatementErrorCode;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\GraphQL\Mutation\ProposalDecision\DecisionFlowContext;
use Capco\AppBundle\GraphQL\Mutation\ProposalDecision\DecisionFlowStrategyInterface;
use Capco\AppBundle\GraphQL\Mutation\ProposalDecision\DecisionTransitionContext;
use Capco\AppBundle\GraphQL\Mutation\ProposalDecision\ImmediatelyEffectiveDecisionFlowStrategy;
use Capco\AppBundle\GraphQL\Mutation\ProposalDecision\StandardDecisionFlowStrategy;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\StatusRepository;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ChangeProposalDecisionMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly StatusRepository $statusRepository,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly TranslatorInterface $translator,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ImmediatelyEffectiveDecisionFlowStrategy $immediatelyEffectiveDecisionFlowStrategy,
        private readonly StandardDecisionFlowStrategy $standardDecisionFlowStrategy
    ) {}

    public function __invoke(Argument $args, $viewer): array
    {
        // Step 1: validate input and access.
        $this->formatInput(input: $args);
        $this->preventNullableViewer(viewer: $viewer);
        $proposal = $this->getProposal(args: $args);

        $errorCode = $this->getErrorCode(proposal: $proposal, args: $args);
        if ($errorCode) {
            return $this->buildErrorPayload(errorCode: $errorCode);
        }

        // Step 2: load or create decision and capture pre-update state.
        $proposalDecision = $this->getOrCreateProposalDecision(proposal: $proposal);
        $oldState = $proposalDecision->getState();
        $transitionContext = $this->computeDecisionTransitionContext(proposalDecision: $proposalDecision, args: $args, oldState: $oldState);

        // Step 3: apply decision changes.
        $this->updateDecision(proposalDecision: $proposalDecision, args: $args, viewer: $viewer);
        $this->handleDecisionOfficialResponse(proposalDecision: $proposalDecision, args: $args, viewer: $viewer);
        $this->setRefusedReasonIfAny(proposalDecision: $proposalDecision, args: $args);

        // Step 4: update related analyses when transitioning to done.
        if ($transitionContext->isTransitionToDone) {
            $this->setAnalysisAndStatementAsTooLate(proposal: $proposal);
        }

        // Step 5: route to immediate or standard flow.
        $errorCode = $this->executeDecisionFlow(
            proposal: $proposal,
            proposalDecision: $proposalDecision,
            args: $args,
            oldState: $oldState,
            transitionContext: $transitionContext
        );
        if (null !== $errorCode) {
            return $this->buildErrorPayload(errorCode: $errorCode);
        }

        // Step 6: return successful payload.
        return [
            'decision' => $proposalDecision,
            'proposal' => $proposal,
            'errorCode' => null,
        ];
    }

    private function getOrCreateProposalDecision(Proposal $proposal): ProposalDecision
    {
        $proposalDecision = $proposal->getDecision();
        if ($proposalDecision) {
            return $proposalDecision;
        }

        $proposalDecision = new ProposalDecision(proposal: $proposal);
        $proposalDecision->setProposal(proposal: $proposal);
        $this->entityManager->persist($proposalDecision);

        return $proposalDecision;
    }

    private function computeDecisionTransitionContext(
        ProposalDecision $proposalDecision,
        Argument $args,
        string $oldState
    ): DecisionTransitionContext {
        $wasDone = ProposalStatementState::DONE === $oldState;
        $isDoneRequested = (bool) $args->offsetGet(offset: 'isDone');
        $isTransitionToDone = $isDoneRequested && !$wasDone;
        $hasOfficialResponseContentChanged = $this->hasOfficialResponseContentChanged(proposalDecision: $proposalDecision, args: $args);
        $shouldDispatchFinalizationEvent
            = $isTransitionToDone
            || ($wasDone && $isDoneRequested && $this->hasDecisionOutcomeChanged(proposalDecision: $proposalDecision, args: $args));

        return new DecisionTransitionContext(
            wasDone: $wasDone,
            isDoneRequested: $isDoneRequested,
            isTransitionToDone: $isTransitionToDone,
            hasOfficialResponseContentChanged: $hasOfficialResponseContentChanged,
            shouldDispatchFinalizationEvent: $shouldDispatchFinalizationEvent
        );
    }

    private function executeDecisionFlow(
        Proposal $proposal,
        ProposalDecision $proposalDecision,
        Argument $args,
        string $oldState,
        DecisionTransitionContext $transitionContext
    ): ?string {
        $strategy = $this->resolveDecisionFlowStrategy(proposal: $proposal);

        return $strategy->execute(
            context: new DecisionFlowContext(
                proposal: $proposal,
                proposalDecision: $proposalDecision,
                args: $args,
                oldState: $oldState,
                transitionContext: $transitionContext
            )
        );
    }

    private function resolveDecisionFlowStrategy(Proposal $proposal): DecisionFlowStrategyInterface
    {
        $analysisConfig = $proposal->getProposalForm()->getAnalysisConfiguration();
        if (null !== $analysisConfig && $analysisConfig->isImmediatelyEffective()) {
            return $this->immediatelyEffectiveDecisionFlowStrategy;
        }

        return $this->standardDecisionFlowStrategy;
    }

    /**
     * @return array{decision: null, errorCode: ?string}
     */
    private function buildErrorPayload(?string $errorCode): array
    {
        return [
            'decision' => null,
            'errorCode' => $errorCode,
        ];
    }

    private function getErrorCode(?Proposal $proposal, Argument $args): ?string
    {
        if (!$proposal) {
            return ProposalStatementErrorCode::NON_EXISTING_PROPOSAL;
        }
        if (
            !$this->authorizationChecker->isGranted(ProposalAnalysisRelatedVoter::DECIDE, $proposal)
        ) {
            return ProposalStatementErrorCode::NOT_ASSIGNED_PROPOSAL;
        }

        if (($args->offsetGet(offset: 'estimatedCost') ?? 0) < 0) {
            return ProposalStatementErrorCode::INVALID_FORM;
        }

        $isDoneRequested = (bool) ($args->offsetGet(offset: 'isDone') ?? false);
        if (!$isDoneRequested) {
            return null;
        }

        $isApproved = $args->offsetGet(offset: 'isApproved');
        if (null === $isApproved) {
            return ProposalStatementErrorCode::DECISION_REQUIRED;
        }

        if (false === $isApproved && null === $args->offsetGet(offset: 'refusedReason')) {
            return ProposalStatementErrorCode::REFUSED_REASON_REQUIRED;
        }

        return null;
    }

    private function getProposal(Argument $args): ?Proposal
    {
        return $this->proposalRepository->find(
            id: GlobalId::fromGlobalId(globalId: $args->offsetGet(offset: 'proposalId'))['id']
        );
    }

    private function updateDecision(
        ProposalDecision $proposalDecision,
        Argument $args,
        User $viewer
    ): void {
        $proposalDecision
            ->setIsApproved(isApproved: $args->offsetGet(offset: 'isApproved'))
            ->setUpdatedBy(updatedBy: $viewer)
            ->setEstimatedCost(estimatedCost: (int) $args->offsetGet(offset: 'estimatedCost'))
            ->setState(
                state: $args->offsetGet(offset: 'isDone') ?? false
                    ? ProposalStatementState::DONE
                    : ProposalStatementState::IN_PROGRESS
            )
        ;
    }

    private function handleDecisionOfficialResponse(
        ProposalDecision $proposalDecision,
        Argument $args,
        User $viewer
    ): ?OfficialResponse {
        $officialResponse = null;
        if (strip_tags(string: (string) $args->offsetGet(offset: 'body')) || !empty($args->offsetGet(offset: 'authors'))) {
            $officialResponse = $proposalDecision->getOfficialResponse();
            if (null === $officialResponse) {
                $officialResponse = new OfficialResponse();
                $officialResponse
                    ->setProposal(proposal: $proposalDecision->getProposal())
                    ->setIsPublished(isPublished: false)
                ;
            }
            $officialResponse->setBody(body: $args->offsetGet(offset: 'body'));
            $this->updateDecisionOfficialResponseAuthors(officialResponse: $officialResponse, args: $args, viewer: $viewer);
        } elseif ($proposalDecision->getOfficialResponse()) {
            $this->entityManager->remove($proposalDecision->getOfficialResponse());
        }

        $proposalDecision->setOfficialResponse(officialResponse: $officialResponse);

        return $officialResponse;
    }

    private function updateDecisionOfficialResponseAuthors(
        OfficialResponse $officialResponse,
        Argument $args,
        User $viewer
    ): OfficialResponse {
        $authors = $args->offsetGet(offset: 'authors') ?? [];
        if (!empty($authors)) {
            foreach ($authors as $authorId) {
                $author = $this->globalIdResolver->resolve(uuidOrGlobalId: $authorId, userOrAnon: $viewer);
                $officialResponseAuthor = (new OfficialResponseAuthor())
                    ->setAuthor(author: $author)
                    ->setOfficialResponse(officialResponse: $officialResponse)
                ;
                $officialResponse->addAuthor(officialResponseAuthor: $officialResponseAuthor);
            }
        }

        return $officialResponse;
    }

    private function hasDecisionOutcomeChanged(
        ProposalDecision $proposalDecision,
        Argument $args
    ): bool {
        $newIsApproved = $args->offsetGet(offset: 'isApproved');
        $oldIsApproved = $proposalDecision->isApproved();
        if ($oldIsApproved !== $newIsApproved) {
            return true;
        }

        $newEstimatedCost = (int) $args->offsetGet(offset: 'estimatedCost');
        $oldEstimatedCost = (int) ($proposalDecision->getEstimatedCost() ?? 0);
        if ($oldEstimatedCost !== $newEstimatedCost) {
            return true;
        }

        if (true === $newIsApproved) {
            return false;
        }

        $newRefusedReasonId = $args->offsetGet(offset: 'refusedReason');
        $oldRefusedReasonId = $proposalDecision->getRefusedReason()?->getId();

        return $oldRefusedReasonId !== $newRefusedReasonId;
    }

    private function hasOfficialResponseContentChanged(
        ProposalDecision $proposalDecision,
        Argument $args
    ): bool {
        $newBody = (string) ($args->offsetGet(offset: 'body') ?? '');
        $newAuthors = $args->offsetGet(offset: 'authors') ?? [];
        sort(array: $newAuthors);

        $officialResponse = $proposalDecision->getOfficialResponse();
        if (null === $officialResponse) {
            return '' !== strip_tags(string: $newBody) || !empty($newAuthors);
        }

        $oldBody = (string) ($officialResponse->getBody() ?? '');
        if ($oldBody !== $newBody) {
            return true;
        }

        $oldAuthorsObject = $officialResponse->getAuthorsObject();
        $oldAuthors = [];
        foreach ($oldAuthorsObject as $author) {
            if (null === $author || null === $author->getId()) {
                continue;
            }

            $authorType = $author instanceof User ? 'User' : 'Organization';
            $oldAuthors[] = GlobalId::toGlobalId(type: $authorType, id: $author->getId());
        }
        sort(array: $oldAuthors);

        return $oldAuthors !== $newAuthors;
    }

    private function setRefusedReasonIfAny(
        ProposalDecision $proposalDecision,
        Argument $args
    ): ProposalDecision {
        if (false === $args->offsetGet(offset: 'isApproved') && $args->offsetGet(offset: 'refusedReason')) {
            $status = $this->statusRepository->find(id: $args->offsetGet(offset: 'refusedReason'));
            $proposalDecision->setRefusedReason(refusedReason: $status);

            return $proposalDecision;
        }

        if (null !== $proposalDecision->getRefusedReason()) {
            $proposalDecision->setRefusedReason(refusedReason: null);
        }

        return $proposalDecision;
    }

    private function setAnalysisAndStatementAsTooLate(Proposal $proposal): Proposal
    {
        $proposalAssessment = $proposal->getAssessment();
        if (
            $proposalAssessment
            && ProposalStatementState::IN_PROGRESS === $proposalAssessment->getState()
        ) {
            $proposalAssessment->setState(state: ProposalStatementState::TOO_LATE);
        }
        if (!empty($proposal->getAnalyses())) {
            foreach ($proposal->getAnalyses() as $analysis) {
                if (ProposalStatementState::IN_PROGRESS === $analysis->getState()) {
                    $analysis->setState(ProposalStatementState::TOO_LATE);
                }
            }
        }

        return $proposal;
    }
}
