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
        $activity = $hasActivity ? new \DateTime(datetime: '2024-01-01') : null;
        $reminder = new \DateTime(datetime: '2025-01-01');
        $participant = (new Participant())->setToken(token: 'retention-participant');
        $participant->setLastContributedAt(lastContributedAt: $activity);
        $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: $reminder);
        if ($anonymized) {
            $participant->setAnonymizedAt(anonymizedAt: new \DateTime(datetime: '2025-01-10'));
        }
        $this->em->persist($participant);
        $this->em->flush();
        $id = $participant->getId();

        $this->request(method: 'GET', uri: '/preserve_account_data/' . $participant->getAnonymizationReminderEmailToken());

        self::assertResponseRedirects();
        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $id);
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
