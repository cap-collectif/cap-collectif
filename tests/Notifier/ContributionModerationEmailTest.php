<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Notifier\ContributionNotifier;
use Capco\Tests\Command\MailerSnapshotCommandTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks moderation recipient, reason and the restored link.
 */
class ContributionModerationEmailTest extends MailerSnapshotCommandTestCase
{
    public function testModeratedContributionEmailContainsReasonAndProposalLink(): void
    {
        $proposal = $this->entityManager->getRepository(Proposal::class)->find(id: 'proposal5');
        self::assertInstanceOf(Proposal::class, $proposal);
        $author = $proposal->getAuthor();
        self::assertNotNull($author);
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ContributionNotifier::class)->onModeration($proposal);

        self::assertCount(1, $emails->messages);
        $message = $emails->messages[0];
        self::assertSame($author->getEmail(), $message->getTo()[0]->getAddress());
        self::assertNotEmpty($message->getFrom());
        self::assertNotEmpty($message->getSubject());
        $body = html_entity_decode(string: (string) $message->getHtmlBody());
        self::assertStringContainsString($author->getUsername(), $body);
        self::assertStringContainsString((string) $proposal->getTrashedReason(), $body);
        self::assertStringContainsString('/proposals/', $body);
    }
}
