<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Entity\SmsCredit;
use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\Entity\UserArchive;
use Capco\AppBundle\Notifier\ContactNotifier;
use Capco\AppBundle\Notifier\DebateNotifier;
use Capco\AppBundle\Notifier\Mediator\MediatorNotifier;
use Capco\AppBundle\Notifier\ReportNotifier;
use Capco\AppBundle\Notifier\SmsNotifier;
use Capco\AppBundle\Notifier\UserArchiveNotifier;
use Capco\Tests\Command\MailerSnapshotCommandTestCase;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks operational notification recipients and content with real templates and SQL rollback.
 */
class OperationalEmailTest extends MailerSnapshotCommandTestCase
{
    public function testContactEmailKeepsSenderIdentityAndMessage(): void
    {
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ContactNotifier::class)->onContact(
            'contact@example.com',
            'visitor@example.com',
            'Visitor Name',
            'The actual question',
            'Question subject',
            'Contact form'
        );

        self::assertCount(1, $emails->messages);
        $this->assertBusinessMessage(message: $emails->messages[0], recipient: 'contact@example.com', content: 'The actual question');
        self::assertSame('visitor@example.com', $emails->messages[0]->getReplyTo()[0]->getAddress());
    }

    public function testMediatorParticipationIsSentToParticipant(): void
    {
        $mediator = $this->entity(class: Mediator::class, id: 'mediator1');
        $participant = $this->entity(class: Participant::class, id: 'participant1');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: MediatorNotifier::class)->onMediatorAddNewParticipant($mediator, $participant);

        self::assertCount(1, $emails->messages);
        $this->assertBusinessMessage(message: $emails->messages[0], recipient: $participant->getEmail(), content: 'http');
        self::assertStringContainsString('notification.pub.participation.subject', (string) $emails->messages[0]->getSubject());
    }

    public function testNewReportNotifiesAdministrationWithReportLink(): void
    {
        $report = $this->entity(class: Reporting::class, id: 2);
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ReportNotifier::class)->onCreate($report);

        self::assertCount(1, $emails->messages);
        // An absolute link to the back office reporting list, which opens the details of this reporting
        $host = self::getContainer()->get(id: 'router')->getContext()->getHost();
        $this->assertBusinessMessage(
            message: $emails->messages[0],
            recipient: 'dev@cap-collectif.com',
            content: "://{$host}/admin-next/reporting?id={$report->getId()}"
        );
        self::assertStringContainsString('reporting.notification.subject', (string) $emails->messages[0]->getSubject());
    }

    public function testReadyArchiveIsSentToTheArchiveOwner(): void
    {
        $archive = $this->entity(class: UserArchive::class, id: 'userArchive2');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: UserArchiveNotifier::class)->onUserArchiveGenerated($archive);

        self::assertCount(1, $emails->messages);
        $this->assertBusinessMessage(message: $emails->messages[0], recipient: $archive->getUser()->getEmail(), content: 'http');
        self::assertStringContainsString('email-name-download-copy', (string) $emails->messages[0]->getSubject());
    }

    public function testAnonymousDebateArgumentReceivesItsConfirmationLink(): void
    {
        $argument = $this->entity(class: DebateAnonymousArgument::class, id: 'DebateAnonymousArgumentAgainst1');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: DebateNotifier::class)->sendArgumentConfirmation($argument);

        self::assertCount(1, $emails->messages);
        $this->assertBusinessMessage(message: $emails->messages[0], recipient: $argument->getEmail(), content: $argument->getToken());
    }

    /** @dataProvider smsOrderScenarios */
    public function testSmsOrderNotifiesBusinessTeam(string $method, string $id): void
    {
        $order = $this->entity(class: SmsOrder::class, id: $id);
        $emails = $this->captureEmails();

        self::getContainer()->get(id: SmsNotifier::class)->{$method}($order);

        self::assertCount(1, $emails->messages);
        $this->assertBusinessMessage(message: $emails->messages[0], recipient: 'developpement@cap-collectif.com', content: 'capco.dev');
    }

    /** @return iterable<string, array{string, string}> */
    public static function smsOrderScenarios(): iterable
    {
        yield 'new order' => ['onCreateSmsOrder', 'smsOrder1'];

        yield 'refill order' => ['onRefillSmsOrder', 'smsOrder2'];
    }

    /** @dataProvider smsCreditScenarios */
    public function testSmsCreditNotifiesEveryAdministrator(string $method, string $linkFragment): void
    {
        $credit = $this->entity(class: SmsCredit::class, id: 'smsCredit1');
        $admins = self::getContainer()->get(id: UserRepository::class)->findByRoleAdminOrSuperAdmin();
        $transform = static fn ($user): string => $user->getEmail();

        $expected = [];

        foreach ($admins as $key => $user) {
            $expected[$key] = $transform(user: $user);
        }
        $emails = $this->captureEmails();

        self::getContainer()->get(id: SmsNotifier::class)->{$method}($credit);

        self::assertCount(\count(value: $expected), $emails->messages);
        self::assertEqualsCanonicalizing($expected, $this->recipients(messages: $emails->messages));
        foreach ($emails->messages as $message) {
            $this->assertBusinessMessage(message: $message, recipient: null, content: $linkFragment);
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function smsCreditScenarios(): iterable
    {
        yield 'initial credit' => ['onInitialSmsCredit', 'admin-next/projects'];

        yield 'refill credit' => ['onRefillSmsCredit', 'admin-next/secure-participation'];
    }

    public function testConsumedSmsCreditsAlertIncludesAdminsAndBusinessTeam(): void
    {
        $admins = self::getContainer()->get(id: UserRepository::class)->findByRoleAdminOrSuperAdmin();
        $transform = static fn ($user): string => $user->getEmail();

        $expected = [];

        foreach ($admins as $key => $user) {
            $expected[$key] = $transform(user: $user);
        }
        $expected[] = 'developpement@cap-collectif.com';
        $emails = $this->captureEmails();

        self::getContainer()->get(id: SmsNotifier::class)->onAlertSmsConsumedCredit(10, 5);

        self::assertCount(\count(value: $expected), $emails->messages);
        self::assertEqualsCanonicalizing($expected, $this->recipients(messages: $emails->messages));
        foreach ($emails->messages as $message) {
            $this->assertBusinessMessage(message: $message, recipient: null, content: 'admin-next/secure-participation');
            self::assertStringContainsString('10', (string) $message->getHtmlBody());
            self::assertStringContainsString('5', (string) $message->getHtmlBody());
        }
    }

    /** @param class-string $class */
    private function entity(string $class, int|string $id): object
    {
        $entity = $this->entityManager->getRepository($class)->find(id: $id);
        self::assertInstanceOf($class, $entity);

        return $entity;
    }

    private function assertBusinessMessage(Email $message, ?string $recipient, string $content): void
    {
        if (null !== $recipient) {
            $transform = static fn (Address $address): string => $address->getAddress();

            $mappedValues = [];

            foreach ($message->getTo() as $key => $address) {
                $mappedValues[$key] = $transform(address: $address);
            }

            self::assertSame([$recipient], $mappedValues);
        } else {
            self::assertNotEmpty($message->getTo());
        }
        self::assertNotEmpty($message->getFrom());
        self::assertNotEmpty($message->getSubject());
        self::assertStringContainsString($content, html_entity_decode(string: (string) $message->getHtmlBody()));
    }

    /** @param list<Email> $messages
     * @return list<string>
     */
    private function recipients(array $messages): array
    {
        $transform = static fn (Email $message): string => $message->getTo()[0]->getAddress();

        $mappedMessages = [];

        foreach ($messages as $message) {
            $mappedMessages[] = $transform(message: $message);
        }

        return $mappedMessages;
    }
}
