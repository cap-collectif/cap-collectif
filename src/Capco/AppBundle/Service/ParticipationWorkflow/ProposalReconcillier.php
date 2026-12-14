<?php

namespace Capco\AppBundle\Service\ParticipationWorkflow;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Helper\SkippedOptionalRequirementsHelper;
use Doctrine\ORM\EntityManagerInterface;

class ProposalReconcillier extends ContributionsReconcilier
{
    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct(em: $em);
    }

    /** @return list<string> */
    public function reconcile(Participant $participant, ContributorInterface $contributorTarget): array
    {
        $this->disableCompletionStatusFilter();

        $proposals = $participant->getProposals()->toArray();
        $transferredProposalIds = [];

        foreach ($proposals as $proposal) {
            $step = $proposal->getProposalForm()->getStep();

            if ($step && $step->isClosed()) {
                continue;
            }

            if (!$step || !$this->canReconcileForStep(step: $step, participant: $participant, contributorTarget: $contributorTarget)) {
                continue;
            }

            $this->reconcileContributor(contribution: $proposal, contributorTarget: $contributorTarget);
            $transferredProposalIds[] = $proposal->getId();

            foreach ($proposal->getResponses() as $response) {
                $response->setContributor($contributorTarget);
            }
        }

        SkippedOptionalRequirementsHelper::flush(em: $this->em, contributor: $contributorTarget, source: $participant);

        return $transferredProposalIds;
    }
}
