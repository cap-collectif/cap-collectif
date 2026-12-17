<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\CapcoAppBundleEvents;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalDecision;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Event\DecisionEvent;
use Capco\AppBundle\Repository\SelectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class DecisionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly SelectionRepository $selectionRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Indexer $indexer
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            CapcoAppBundleEvents::DECISION_APPROVED => 'onDecisionApproved',
            CapcoAppBundleEvents::DECISION_REFUSED => 'onDecisionRefused',
        ];
    }

    public function publishPostIfAny(ProposalDecision $decision): void
    {
        if ($officialResponsePost = $decision->getOfficialResponse()) {
            $officialResponsePost->setIsPublished(isPublished: true);
            $this->entityManager->flush();
            $this->indexer->index(entityFQN: Post::class, identifier: $officialResponsePost->getId());
            $this->indexer->finishBulk();
        }
    }

    public function onDecisionApproved(DecisionEvent $decisionEvent): void
    {
        $proposal = $decisionEvent->getProposal();
        $decision = $decisionEvent->getDecision();
        $analysisConfig = $decisionEvent->getAnalysisConfig();
        $analysisStep = $analysisConfig->getAnalysisStep();

        $this->applyCostDecision(analysisConfig: $analysisConfig, decision: $decision, proposal: $proposal);

        $favourableStatus = $analysisConfig->getFavourableStatus();
        $moveToStep = $analysisConfig->getMoveToSelectionStep();

        // Let's publish official response
        $this->publishPostIfAny(decision: $decision);

        // Let's apply favourable status
        $this->applyProposalStatus(proposal: $proposal, step: $analysisStep, status: $favourableStatus);

        // Let's apply move
        if ($moveToStep) {
            $moveToselection = $this->selectionRepository->findOneBy(criteria: [
                'proposal' => $proposal,
                'selectionStep' => $moveToStep,
            ]);
            if (!$moveToselection) {
                $moveToselection = new Selection();
                $moveToselection->setSelectionStep(selectionStep: $moveToStep);
                $moveToselection->setStatus(status: $analysisConfig->getSelectionStepStatus());
                $proposal->addSelection(selection: $moveToselection);
                $this->entityManager->persist($moveToselection);
            }
        }

        $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal->getId());
        $this->indexer->finishBulk();
    }

    public function onDecisionRefused(DecisionEvent $decisionEvent): void
    {
        $proposal = $decisionEvent->getProposal();
        $decision = $decisionEvent->getDecision();
        $analysisConfig = $decisionEvent->getAnalysisConfig();
        $analysisStep = $analysisConfig->getAnalysisStep();

        // Let's publish official response
        $this->publishPostIfAny(decision: $decision);

        $this->applyCostDecision(analysisConfig: $analysisConfig, decision: $decision, proposal: $proposal);

        $refusedStatus = $decision->getRefusedReason();

        // Let's apply refused status
        $this->applyProposalStatus(proposal: $proposal, step: $analysisStep, status: $refusedStatus);

        $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal->getId());
        $this->indexer->finishBulk();
    }

    private function applyProposalStatus(
        Proposal $proposal,
        AbstractStep $step,
        ?Status $status
    ): void {
        if ($status) {
            if ($step instanceof SelectionStep) {
                $analysisSelection = $this->selectionRepository->findOneBy(criteria: [
                    'proposal' => $proposal,
                    'selectionStep' => $step,
                ]);
                if (!$analysisSelection) {
                    throw new \RuntimeException(message: 'This should not happen', code: 1);
                }
                $analysisSelection->setStatus($status);
            }
            if ($step instanceof CollectStep) {
                $proposal->setStatus(status: $status);
            }
        }
    }

    private function applyCostDecision(
        AnalysisConfiguration $analysisConfig,
        ProposalDecision $decision,
        Proposal $proposal
    ): void {
        if ($analysisConfig->isCostEstimationEnabled()) {
            $estimatedCost = $decision->getEstimatedCost();

            if (null !== $estimatedCost && $estimatedCost > 0) {
                $proposal->setEstimation(estimation: $estimatedCost);
            }
        }
    }
}
