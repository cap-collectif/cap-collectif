<?php

namespace Capco\Tests\Controller;

use Capco\AppBundle\Entity\Participant;
use Capco\Tests\UserBundle\Functional\AccountWebTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the retention link over HTTP and reloads persisted dates.
 */
final class ParticipantDataRetentionTest extends AccountWebTestCase
{
    /** @dataProvider retentionStates */
    public function testRetentionLinkOnlyRestartsAnExistingCycle(bool $hasActivity, bool $anonymized): void
    {
        $activity = $hasActivity ? new \DateTime('2024-01-01') : null;
        $reminder = new \DateTime('2025-01-01');
        $participant = (new Participant())->setToken('retention-participant');
        $participant->setLastContributedAt($activity);
        $participant->setAnonymizationReminderEmailSentAt($reminder);
        if ($anonymized) {
            $participant->setAnonymizedAt(new \DateTime('2025-01-10'));
        }
        $this->em->persist($participant);
        $this->em->flush();
        $id = $participant->getId();

        $this->request('GET', '/preserve_account_data/' . $participant->getAnonymizationReminderEmailToken());

        self::assertResponseRedirects();
        $this->em->clear();
        $participant = $this->em->find(Participant::class, $id);
        self::assertInstanceOf(Participant::class, $participant);
        if ($hasActivity && !$anonymized) {
            self::assertNotNull($participant->getLastContributedAt());
            self::assertGreaterThan($activity, $participant->getLastContributedAt());
            self::assertNull($participant->getAnonymizationReminderEmailSentAt());
        } else {
            self::assertEquals($activity, $participant->getLastContributedAt());
            self::assertEquals($reminder, $participant->getAnonymizationReminderEmailSentAt());
        }
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function retentionStates(): iterable
    {
        yield 'existing activity' => [true, false];

        yield 'activity removed by migration' => [false, false];

        yield 'already anonymized' => [false, true];
    }
}
