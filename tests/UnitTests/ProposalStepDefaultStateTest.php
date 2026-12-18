<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ProposalsState;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks the default proposals state of real collect and selection steps through their public API.
 */
final class ProposalStepDefaultStateTest extends TestCase
{
    /** @dataProvider steps */
    public function testAStepArchivingProposalsAutomaticallyHidesTheArchivedOnesByDefault(CollectStep|SelectionStep $step): void
    {
        $step->setProposalArchivedTime(proposalArchivedTime: 12);

        self::assertSame(ProposalsState::PUBLISHED, $step->getDefaultProposalsState());
    }

    /** @dataProvider steps */
    public function testAStepWithoutAutomaticArchivingShowsEveryProposalByDefault(CollectStep|SelectionStep $step): void
    {
        $step->setProposalArchivedTime(proposalArchivedTime: 0);

        self::assertSame(ProposalsState::ALL, $step->getDefaultProposalsState());
    }

    /**
     * @return iterable<string, array{CollectStep|SelectionStep}>
     */
    public function steps(): iterable
    {
        yield 'collect step' => [new CollectStep()];

        yield 'selection step' => [new SelectionStep()];
    }
}
