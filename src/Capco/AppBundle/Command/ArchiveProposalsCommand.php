<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalArchiveLimitDateResolver;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\SelectionStepRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ArchiveProposalsCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProposalRepository $proposalRepository,
        private readonly CollectStepRepository $collectStepRepository,
        private readonly SelectionStepRepository $selectionStepRepository,
        private readonly ProposalArchiveLimitDateResolver $proposalArchiveLimitDateResolver,
        private readonly Indexer $indexer
    ) {
        parent::__construct();
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $collectSteps = $this->collectStepRepository->findProposalArchivableSteps();
        $selectionSteps = $this->selectionStepRepository->findProposalArchivableSteps();
        $steps = array_merge($collectSteps, $selectionSteps);

        $now = new \DateTime();

        /** * @var AbstractStep[] $steps  */
        foreach ($steps as $step) {
            $voteThreshold = $step->getVoteThreshold();
            $proposals = $this->proposalRepository->findArchivableByStep(step: $step, voteThreshold: $voteThreshold);

            $count = 0;

            /** * @var Proposal $proposal  */
            foreach ($proposals as $proposal) {
                $dateLimit = $this->getProposalArchivedDateLimit(proposal: $proposal);
                if ($dateLimit < $now) {
                    ++$count;
                    $proposal->setIsArchived(true);
                    $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal->getId());
                }
            }

            $this->indexer->finishBulk();

            $output->writeln(messages: "Archiving {$count} proposals for step : {$step->getTitle()}");
            $this->em->flush();
        }

        return 0;
    }

    protected function configure()
    {
        $this->setName(name: 'capco:archiving-proposals');
        $this->setDescription(description: 'Archiving proposals that did not reach enough votes after a configured limit date.');
    }

    private function getProposalArchivedDateLimit(Proposal $proposal): \DateTime
    {
        return $this->proposalArchiveLimitDateResolver->__invoke(proposal: $proposal);
    }
}
