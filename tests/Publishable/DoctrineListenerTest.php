<?php

namespace Capco\Tests\Publishable;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Publishable\DoctrineListener;
use Capco\AppBundle\Toggle\Manager;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class DoctrineListenerTest extends TestCase
{
    public function testPriorModerationUnpublishesAnInitiallyPublishedProposal(): void
    {
        $step = (new CollectStep())->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $proposal = (new Proposal())
            ->setProposalForm(proposalForm: (new ProposalForm())->setStep(step: $step))
            ->setPublishedAt(publishedAt: new \DateTime())
        ;
        $event = $this->createMock(LifecycleEventArgs::class);
        $event->method('getObject')->willReturn($proposal);

        (new DoctrineListener(manager: $this->createMock(Manager::class)))->prePersist(args: $event);

        self::assertTrue($proposal->requiresPriorModeration());
        self::assertFalse($proposal->isPublished());
    }
}
