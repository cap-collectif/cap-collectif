<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Mailer\Message\Contribution\ContributionModerationMessage;
use Capco\AppBundle\Mailer\Message\MessagesList;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPendingAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPublicationMessage;
use Capco\Tests\Command\DatabaseCommandTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Ensures every prior-moderation email is available in the development preview with proposal project and step context.
 */
class ProposalModerationEmailPreviewTest extends DatabaseCommandTestCase
{
    /** @dataProvider moderationEmailPreviews */
    public function testModerationEmailPreviewProvidesProposalProjectAndStepContext(
        string $messageType,
        string $messageClass,
        string $contextKey
    ): void {
        self::assertArrayHasKey($messageType, MessagesList::MESSAGES_LIST);
        self::assertSame($messageClass, MessagesList::MESSAGES_LIST[$messageType]);
        self::assertArrayHasKey($messageType, MessagesList::TEMPLATE_LIST);
        self::assertTrue(method_exists(object_or_class: $messageClass, method: 'mockData'));

        /** @var array{proposal?: object, contribution?: object, user_locale?: string} $data */
        $data = $messageClass::mockData(self::getContainer());
        $contribution = $data[$contextKey];

        self::assertNotEmpty($contribution->getStep()->getProject()->getTitle());
        self::assertNotEmpty($contribution->getStep()->getTitle());
        self::assertArrayHasKey('user_locale', $data);
    }

    /** @return iterable<string, array{string, class-string, string}> */
    public static function moderationEmailPreviews(): iterable
    {
        yield 'pending administration' => [
            'proposal_moderation_pending_admin',
            ProposalModerationPendingAdminMessage::class,
            'proposal',
        ];

        yield 'publication' => [
            'proposal_moderation_publication',
            ProposalModerationPublicationMessage::class,
            'proposal',
        ];

        yield 'refusal' => [
            'proposal_moderation_refusal',
            ContributionModerationMessage::class,
            'contribution',
        ];
    }
}
