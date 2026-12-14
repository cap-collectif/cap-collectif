<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\Notifier\AnalysisNotifier;
use Capco\AppBundle\Notifier\ProposalNewsNotifier;
use Capco\AppBundle\Notifier\ProposalNotifier;
use Capco\AppBundle\Notifier\ProposalRevisionNotifier;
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
 * @phpunit-reason Checks proposal notification recipients and business content with real templates and SQL rollback.
 */
class ProposalBusinessEmailTest extends MailerSnapshotCommandTestCase
{
    /**
     * @dataProvider assignmentScenarios
     *
     * @param list<string> $proposalIds
     */
    public function testAnalysisAssignmentAndRevocationReachOnlyAssignedUser(bool $assigned, array $proposalIds): void
    {
        $analyst = self::getContainer()->get(id: UserRepository::class)->find('userMickael');
        self::assertNotNull($analyst);
        $transform = fn (string $id): object => $this->entity(class: Proposal::class, id: $id);

        $proposals = [];

        foreach ($proposalIds as $key => $id) {
            $proposals[$key] = $transform(id: $id);
        }
        $emails = $this->captureEmails();
        $notifier = self::getContainer()->get(id: AnalysisNotifier::class);

        if ($assigned) {
            $notifier->onAssignation($analyst, $proposals, 'admin.global.evaluers');
        } else {
            $notifier->onRevoke($analyst, $proposals);
        }

        self::assertCount(1, $emails->messages);
        $this->assertBusinessEmail(message: $emails->messages[0], recipient: $analyst->getEmail());
        foreach ($proposals as $proposal) {
            self::assertStringContainsString($proposal->getTitle(), (string) $emails->messages[0]->getHtmlBody());
        }
    }

    /** @return iterable<string, array{bool, list<string>}> */
    public static function assignmentScenarios(): iterable
    {
        yield 'single assignment' => [true, ['proposal110']];

        yield 'multiple assignments' => [true, ['proposal110', 'proposal111']];

        yield 'single revocation' => [false, ['proposal110']];

        yield 'multiple revocations' => [false, ['proposal110', 'proposal111']];
    }

    public function testProposalCreationNotifiesAdministrationAndAcknowledgesAuthor(): void
    {
        $proposal = $this->entity(class: Proposal::class, id: 'proposal1');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ProposalNotifier::class)->onCreate($proposal);

        self::assertCount(2, $emails->messages);
        $authorMessage = $emails->getMessageForRecipient(recipient: $proposal->getAuthor()->getEmail());
        $this->assertBusinessEmail(message: $authorMessage, recipient: $proposal->getAuthor()->getEmail());
        self::assertSame('acknowledgement-of-receipt', $authorMessage->getSubject());
        $this->assertBusinessEmail(message: $emails->getMessageForRecipient(recipient: 'dev@cap-collectif.com'), recipient: 'dev@cap-collectif.com');
        foreach ($emails->messages as $message) {
            $this->assertBusinessEmail(message: $message);
        }
    }

    public function testProposalWithoutAcknowledgementConfigurationDoesNotEmailItsAuthor(): void
    {
        $proposal = $this->entity(class: Proposal::class, id: 'proposal22');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ProposalNotifier::class)->onCreate($proposal);

        $recipients = [];
        foreach ($emails->messages as $message) {
            foreach ($message->getTo() as $address) {
                $recipients[] = $address->getAddress();
            }
        }
        self::assertCount(1, $emails->messages);
        self::assertNotContains($proposal->getAuthor()->getEmail(), $recipients);
    }

    public function testProposalUpdateAcknowledgesTheAuthor(): void
    {
        $proposal = $this->entity(class: Proposal::class, id: 'proposal10');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ProposalNotifier::class)->onUpdate($proposal, new \DateTime(datetime: '2017-02-02'));

        self::assertCount(2, $emails->messages);
        $message = $emails->getMessageForRecipient(recipient: $proposal->getAuthor()->getEmail());
        $this->assertBusinessEmail(message: $message, recipient: $proposal->getAuthor()->getEmail());
        $this->assertBusinessEmail(message: $emails->getMessageForRecipient(recipient: 'dev@cap-collectif.com'), recipient: 'dev@cap-collectif.com');
        self::assertSame('acknowledgement-of-receipt', $message->getSubject());
        self::assertStringContainsString($proposal->getSlug(), (string) $message->getHtmlBody());
    }

    public function testProposalDeletionNotifiesAdministration(): void
    {
        $proposal = $this->entity(class: Proposal::class, id: 'proposal12');
        $proposal->setDeletedAt(new \DateTime(datetime: '2018-01-01'));
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ProposalNotifier::class)->onDelete($proposal);

        self::assertCount(1, $emails->messages);
        $this->assertBusinessEmail(message: $emails->messages[0], recipient: 'dev@cap-collectif.com');
        self::assertStringContainsString('notification.contribution.delete.body', (string) $emails->messages[0]->getHtmlBody());
        foreach ($emails->messages as $message) {
            $this->assertBusinessEmail(message: $message);
        }
    }

    /** @dataProvider proposalChangeScenarios */
    public function testProposalChangesNotifyAssignedReviewers(string $change): void
    {
        $proposal = $this->entity(class: Proposal::class, id: 'proposal110');
        $emails = $this->captureEmails();
        $notifier = self::getContainer()->get(id: ProposalNotifier::class);

        if ('updated' === $change) {
            $notifier->onUpdate($proposal, new \DateTime(datetime: '2020-01-02'));
        } else {
            $proposal->setDeletedAt(new \DateTime(datetime: '2020-01-02'));
            $notifier->onDelete($proposal, $proposal->getSupervisor(), $proposal->getDecisionMaker());
        }

        $reviewers = [$proposal->getSupervisor(), $proposal->getDecisionMaker(), ...$proposal->getAnalysts()->toArray()];
        self::assertCount(3, $reviewers);
        foreach ($reviewers as $reviewer) {
            self::assertNotNull($reviewer);
            $message = $emails->getMessageForRecipient(recipient: $reviewer->getEmail());
            $this->assertBusinessEmail(message: $message, recipient: $reviewer->getEmail());
            self::assertStringContainsString($proposal->getTitle(), (string) $message->getHtmlBody());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function proposalChangeScenarios(): iterable
    {
        yield 'updated' => ['updated'];

        yield 'deleted' => ['deleted'];
    }

    public function testOfficialAnswerIsSentToProposalAuthor(): void
    {
        $proposal = $this->entity(class: Proposal::class, id: 'proposalIdf4');
        $post = $this->entity(class: Post::class, id: 'post18');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ProposalNotifier::class)->onOfficialAnswer($proposal, $post);

        self::assertCount(1, $emails->messages);
        $this->assertBusinessEmail(message: $emails->messages[0], recipient: $proposal->getAuthor()->getEmail());
        self::assertStringContainsString(json_encode(value: 'Très bien tout ça je valide', flags: \JSON_THROW_ON_ERROR), (string) $emails->messages[0]->getHtmlBody());
    }

    /** @dataProvider analysisPublicationScenarios */
    public function testAnalysisPublicationNotifiesAppropriateRoles(string $method, string $proposalId): void
    {
        $proposal = $this->entity(class: Proposal::class, id: $proposalId);
        $emails = $this->captureEmails();
        $notifier = self::getContainer()->get(id: ProposalNotifier::class);

        if ('onAnalysisPublication' === $method) {
            $analysis = $this->entity(class: ProposalAnalysis::class, id: 'proposalAnalysis1');
            $notifier->{$method}($proposal, new \DateTime(datetime: '2020-01-01'), $analysis);
        } elseif ('onLastAnalysisPublication' === $method) {
            $notifier->{$method}($proposal);
        } else {
            $notifier->{$method}($proposal, new \DateTime(datetime: '2020-01-01'));
        }

        self::assertNotEmpty($emails->messages);
        $actualRecipients = [];
        foreach ($emails->messages as $message) {
            $this->assertBusinessEmail(message: $message);
            foreach ($message->getTo() as $address) {
                $actualRecipients[] = $address->getAddress();
            }
        }
        if ('onAssessmentPublication' === $method) {
            self::assertContains($proposal->getDecisionMaker()->getEmail(), $actualRecipients);
        } else {
            self::assertContains($proposal->getSupervisor()->getEmail(), $actualRecipients);
        }
        if (\in_array(needle: $method, haystack: ['onAnalysisPublication', 'onLastAnalysisPublication'], strict: true)) {
            self::assertContains($proposal->getDecisionMaker()->getEmail(), $actualRecipients);
            self::assertCount(2, $emails->messages);
        }
        if ('onDecisionPublication' === $method) {
            foreach ($proposal->getAnalysts() as $analyst) {
                self::assertContains($analyst->getEmail(), $actualRecipients);
            }
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function analysisPublicationScenarios(): iterable
    {
        yield 'analysis to supervisor and decision maker' => ['onAnalysisPublication', 'proposal109'];

        yield 'last analysis to supervisor and decision maker' => ['onLastAnalysisPublication', 'proposal109'];

        yield 'assessment to decision maker' => ['onAssessmentPublication', 'proposal113'];

        yield 'decision to administrators supervisor and analysts' => ['onDecisionPublication', 'proposal113'];
    }

    public function testCompletedRevisionNotifiesAssignedReviewers(): void
    {
        $proposal = $this->entity(class: Proposal::class, id: 'proposalIdf1');
        $revision = $this->entity(class: ProposalRevision::class, id: 'proposalRevision2');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ProposalRevisionNotifier::class)->onUpdate([$revision], $proposal, '2020-01-02');

        $expectedRecipients = [];
        foreach ([$proposal->getSupervisor(), $proposal->getDecisionMaker(), ...$proposal->getAnalysts()->toArray()] as $reviewer) {
            if ($reviewer) {
                $expectedRecipients[] = $reviewer->getEmail();
            }
        }
        $expectedRecipients = array_values(array: array_unique(array: $expectedRecipients));
        self::assertNotEmpty($expectedRecipients);
        self::assertCount(\count(value: $expectedRecipients), $emails->messages);
        $transform = static fn (Email $message): string => $message->getTo()[0]->getAddress();

        $mappedValues = [];

        foreach ($emails->messages as $key => $message2) {
            $mappedValues[$key] = $transform(message: $message2);
        }

        self::assertEqualsCanonicalizing($expectedRecipients, $mappedValues);
        foreach ($emails->messages as $message) {
            $this->assertBusinessEmail(message: $message);
        }
    }

    /** @dataProvider newsScenarios */
    public function testProposalNewsOnlyNotifiesSubscribedAdministrators(string $method): void
    {
        $post = $this->entity(class: Post::class, id: 'post18');
        $subscribers = self::getContainer()->get(id: UserRepository::class)->findBy(['subscribedToProposalNews' => true]);
        $transform = static fn ($user): string => $user->getEmail();

        $expectedRecipients = [];

        foreach ($subscribers as $key => $user) {
            $expectedRecipients[$key] = $transform(user: $user);
        }
        self::assertNotEmpty($expectedRecipients);
        $emails = $this->captureEmails();
        $notifier = self::getContainer()->get(id: ProposalNewsNotifier::class);

        if ('onDelete' === $method) {
            $notifier->onDelete(['proposalName' => 'Proposal news', 'projectName' => 'The project', 'postAuthor' => 'Author']);
        } else {
            $notifier->{$method}($post);
        }

        self::assertCount(\count(value: $expectedRecipients), $emails->messages);
        $actualRecipients = [];
        foreach ($emails->messages as $message) {
            $this->assertBusinessEmail(message: $message);
            $actualRecipients[] = $message->getTo()[0]->getAddress();
        }
        self::assertEqualsCanonicalizing($expectedRecipients, $actualRecipients);
    }

    /** @return iterable<string, array{string}> */
    public static function newsScenarios(): iterable
    {
        yield 'created' => ['onCreate'];

        yield 'updated' => ['onUpdate'];

        yield 'deleted' => ['onDelete'];
    }

    /** @param class-string $class */
    private function entity(string $class, string $id): object
    {
        $entity = $this->entityManager->getRepository($class)->find(id: $id);
        self::assertInstanceOf($class, $entity);

        return $entity;
    }

    private function assertBusinessEmail(Email $message, ?string $recipient = null): void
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
        self::assertStringContainsString('http', (string) $message->getHtmlBody());
    }
}
