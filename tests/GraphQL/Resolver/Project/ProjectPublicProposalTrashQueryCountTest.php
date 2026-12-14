<?php

namespace Capco\Tests\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\Resolver\Project\ProjectPublicProposalTrashResolver;
use Capco\Tests\IdentityWebTestCase;
use Doctrine\DBAL\Logging\DebugStack;
use Overblog\GraphQLBundle\Definition\Argument;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class ProjectPublicProposalTrashQueryCountTest extends IdentityWebTestCase
{
    public function testPrivateSelectedPageLoadsSelectionsInOneBatch(): void
    {
        $project = $this->em->find(className: Project::class, id: 'priorModerationProject');
        $form = $this->em->find(className: ProposalForm::class, id: 'priorModerationForm');
        $collect = $this->em->find(className: CollectStep::class, id: 'priorModerationStep');
        $selectionStep = $this->em->find(className: SelectionStep::class, id: 'selectionStepIdfAnalyse');
        self::assertInstanceOf(Project::class, $project);
        self::assertInstanceOf(ProposalForm::class, $form);
        self::assertInstanceOf(CollectStep::class, $collect);
        self::assertInstanceOf(SelectionStep::class, $selectionStep);
        $collect->setPrivate(private: true);
        $selectionStep->setIsEnabled(isEnabled: true);
        $selectionStep->getProjectAbstractStep()->setProject(project: $project);

        foreach (['proposal1', 'proposal2'] as $index => $id) {
            $proposal = $this->em->find(className: Proposal::class, id: $id);
            self::assertInstanceOf(Proposal::class, $proposal);
            $proposal->setProposalForm(proposalForm: $form)
                ->setReference(reference: 990001 + $index)
                ->setPublishedAt(publishedAt: new \DateTime(datetime: '2026-01-03 10:00:00'))
                ->setDraft(draft: false)
                ->setIsArchived(isArchived: false)
                ->setRequiresPriorModeration(requiresPriorModeration: false)
                ->setTrashedStatus(status: Trashable::STATUS_VISIBLE)
                ->setDeletedAt(null)
            ;
            $selection = (new Selection())->setProposal(proposal: $proposal)->setSelectionStep(selectionStep: $selectionStep);
            $this->em->persist($selection);
        }
        $this->em->flush();
        $this->em->clear();
        $project = $this->em->find(className: Project::class, id: 'priorModerationProject');
        self::assertInstanceOf(Project::class, $project);
        $resolver = self::getContainer()->get(id: ProjectPublicProposalTrashResolver::class);
        $configuration = $this->em->getConnection()->getConfiguration();
        $previousLogger = $configuration->getSQLLogger();
        $logger = new DebugStack();
        $configuration->setSQLLogger(logger: $logger);

        try {
            $connection = $resolver($project, new Argument(rawArguments: ['first' => 2]));
            self::assertSame(2, $connection->getTotalCount());
            self::assertCount(2, $connection->getEdges());
            $ids = [];
            foreach ($connection->getEdges() as $edge) {
                $visibleProposal = $edge->getNode()['visibleProposal'];
                self::assertInstanceOf(Proposal::class, $visibleProposal);
                $ids[] = $visibleProposal->getId();
            }
            self::assertCount(2, array_unique(array: $ids));
            $selectionJoins = array_filter(array: $logger->queries, callback: static fn (array $query): bool => (bool) preg_match(pattern: '/\bLEFT JOIN selection\b/i', subject: (string) $query['sql']));
            $individualCollections = array_filter(array: $logger->queries, callback: static fn (array $query): bool => 1 === preg_match(pattern: '/\bFROM\s+([a-z_]+)/i', subject: (string) $query['sql'], matches: $matches)
                && 'selection' === strtolower(string: $matches[1]));
            self::assertCount(1, $selectionJoins, 'Selections must be fetched in one batch for the current page.');
            self::assertCount(0, $individualCollections, 'Selections must not be fetched once per proposal.');
        } finally {
            $configuration->setSQLLogger(logger: $previousLogger);
        }
    }
}
