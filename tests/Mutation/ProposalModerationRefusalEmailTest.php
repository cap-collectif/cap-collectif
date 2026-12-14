<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Message\ProposalModerationDecisionEmailMessage;
use Capco\Tests\Mailer\EmailWebTestCase;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemoryTransport;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the real publication-status mutation and captures its author notification.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
class ProposalModerationRefusalEmailTest extends EmailWebTestCase
{
    private InMemoryTransport $asyncTransport;

    public function testCreatingAndSubmittingDraftQueuesOnlyOneCreationNotification(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $proposal->getStep()->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $this->em->flush();
        $this->browser->loginUser(user: $this->em->find(className: User::class, id: 'userAdmin'));

        $result = $this->graphql(
            query: 'mutation($input: CreateProposalInput!) { createProposal(input: $input) { proposal { id publicationStatus } } }',
            variables: ['input' => ['proposalFormId' => 'proposalForm1', 'draft' => true, 'title' => 'Draft awaiting submission', 'body' => 'Proposal content']]
        );

        self::assertSame('DRAFT', $result['createProposal']['proposal']['publicationStatus']);
        self::assertSame([], $this->messages);
        $id = $result['createProposal']['proposal']['id'];
        $draft = $this->em->find(className: Proposal::class, id: GlobalId::fromGlobalId(globalId: $id)['id']);
        $draft->setCategory(category: $proposal->getCategory())->setDistrict(district: $proposal->getDistrict())->setAddress(address: $proposal->getAddress());
        $this->em->flush();
        $this->graphql(
            query: 'mutation($input: ChangeProposalContentInput!) { changeProposalContent(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'id' => $id,
                'draft' => false,
                'responses' => [
                    ['question' => GlobalId::toGlobalId(type: 'Question', id: '1'), 'value' => ''],
                    ['question' => GlobalId::toGlobalId(type: 'Question', id: '3'), 'value' => 'Required answer'],
                    ['question' => GlobalId::toGlobalId(type: 'Question', id: '11'), 'medias' => ['media10']],
                    ['question' => GlobalId::toGlobalId(type: 'Question', id: '12'), 'medias' => ['media10']],
                ],
            ]]
        );
        self::assertCount(1, $this->messages);
        self::assertSame('proposal.create', $this->messages[0]['type']);
    }

    public function testSubmittingDraftWaitsForEmailConfirmationBeforeNotifyingModerators(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $proposal->getStep()->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $author = $this->account()->setConfirmationToken(confirmationToken: str_repeat(string: 'z', times: 43));
        $proposal->setAuthor(author: $author)->setDraft(draft: true);
        $author->getProposals()->add($proposal);
        $this->em->flush();
        $id = $proposal->getId();
        $this->browser->loginUser(user: $this->em->find(className: User::class, id: 'userAdmin'));

        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalContentInput!) { changeProposalContent(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $id), 'draft' => false]]
        );
        self::assertSame('UNPUBLISHED', $result['changeProposalContent']['proposal']['publicationStatus']);
        self::assertSame([], $this->messages);

        $this->browser->restart();
        $this->request(method: 'GET', uri: '/account/email_confirmation/' . str_repeat(string: 'z', times: 43));
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame([['type' => 'proposal.create', 'body' => ['proposalId' => $id]]], $this->messages);
    }

    /** @dataProvider moderationSettingsAtSubmission */
    public function testSubmittingDraftUsesCurrentModerationSetting(bool $initialModeration, bool $currentModeration): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: $initialModeration);
        $id = $proposal->getId();
        $step = $proposal->getStep();
        self::assertNotNull($step);
        $step->setIsProposalModerationEnabled(isProposalModerationEnabled: $currentModeration);
        $this->em->flush();
        $this->em->getConnection()->executeStatement(sql: 'UPDATE proposal SET is_draft = 1, is_archived = 0 WHERE id = :id', params: ['id' => $id]);
        $this->em->clear();
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        $this->browser->loginUser(user: $admin);

        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalContentInput!) { changeProposalContent(input: $input) { proposal { publicationStatus published } } }',
            variables: ['input' => ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $id), 'draft' => false]]
        );

        self::assertSame($currentModeration ? 'MODERATED' : 'PUBLISHED', $result['changeProposalContent']['proposal']['publicationStatus']);
        self::assertSame(!$currentModeration, $result['changeProposalContent']['proposal']['published']);
        self::assertContains(['type' => 'proposal.create', 'body' => ['proposalId' => $id]], $this->messages);
        $this->em->clear();
        $persisted = $this->em->find(className: Proposal::class, id: $id);
        self::assertSame($currentModeration, $persisted->requiresPriorModeration());
        self::assertSame(!$currentModeration, $persisted->isPublished());
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function moderationSettingsAtSubmission(): iterable
    {
        yield 'moderation remains enabled' => [true, true];

        yield 'moderation disabled after draft' => [true, false];

        yield 'moderation enabled after draft' => [false, true];
    }

    public function testRefusedProposalCannotBeRequeuedAndKeepsModerationAudit(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $id = $proposal->getId();
        $this->em->getConnection()->executeStatement(
            sql: "UPDATE proposal SET trashed_status = 'visible', trashed_reason = 'Refusal reason', moderated_at = '2026-01-02 03:04:05', moderated_by_id = 'userAdmin' WHERE id = :id",
            params: ['id' => $id]
        );
        $this->em->clear();
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        $this->browser->loginUser(user: $admin);

        $result = $this->graphResponse(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => ['proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $id), 'publicationStatus' => 'MODERATED']]
        );

        self::assertSame('admin.proposal.moderation.invalid-initial-decision', $result['errors'][0]['message']);
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $id);
        self::assertSame('Refusal reason', $proposal->getTrashedReason());
        self::assertSame('userAdmin', $proposal->getModeratedBy()->getId());
        self::assertSame('2026-01-02 03:04:05', $proposal->getModeratedAt()->format(format: 'Y-m-d H:i:s'));
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Exercises the HTTP mutation against a proposal modified after the administrator opened it.
     */
    public function testModerationDecisionRejectsAProposalModifiedSinceItWasDisplayed(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $expectedUpdatedAt = $proposal->getUpdatedAt()?->format(format: \DATE_ATOM);

        $this->em->getConnection()->executeStatement(
            sql: 'UPDATE proposal SET updated_at = DATE_ADD(COALESCE(updated_at, NOW()), INTERVAL 1 SECOND) WHERE id = :proposalId',
            params: ['proposalId' => $proposal->getId()]
        );
        $this->em->clear();
        $this->browser->loginUser(user: $admin);

        $response = $this->graphResponse(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'PUBLISHED',
                'expectedModeratedAt' => null,
                'expectedUpdatedAt' => $expectedUpdatedAt,
            ]]
        );

        self::assertSame('admin.proposal.moderation.updated-since-displayed', $response['errors'][0]['message']);
        self::assertCount(0, $this->asyncTransport->getSent());
        self::assertCount(0, $this->emails->messages);
        $this->em->clear();
        $unchangedProposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $unchangedProposal);
        self::assertFalse($unchangedProposal->isPublished());
        self::assertNull($unchangedProposal->getModeratedAt());
    }

    public function testModeratedRefusalEmailsTheAuthorWithoutACorbeilleLink(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $expectedUpdatedAt = $proposal->getUpdatedAt()?->format(format: \DATE_ATOM);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $reason = 'The proposal does not meet the publication rules.';
        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus trashedReason } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'TRASHED',
                'trashedReason' => $reason,
                'expectedModeratedAt' => null,
                'expectedUpdatedAt' => $expectedUpdatedAt,
            ]]
        );

        self::assertSame('TRASHED', $result['changeProposalPublicationStatus']['proposal']['publicationStatus']);
        self::assertSame($reason, $result['changeProposalPublicationStatus']['proposal']['trashedReason']);
        $this->processDecisionEmails(expectedCount: 1);
        self::assertCount(1, $this->emails->messages);
        $email = $this->emails->messages[0];
        self::assertSame($proposal->getAuthor()->getEmail(), $email->getTo()[0]->getAddress());
        self::assertStringContainsString($reason, (string) $email->getHtmlBody());
        self::assertStringNotContainsString('moderation.notification.contribution', (string) $email->getHtmlBody());
    }

    public function testNonModeratedRefusalDoesNotEmailTheAuthor(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: false);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'TRASHED',
            ]]
        );

        self::assertCount(0, $this->asyncTransport->getSent());
        self::assertCount(0, $this->emails->messages);
    }

    public function testQueuedRefusalKeepsTheReasonRecordedAtDecisionTime(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $this->browser->loginUser(user: $this->em->find(className: User::class, id: 'userAdmin'));
        $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'TRASHED',
                'trashedReason' => 'First reason',
                'expectedModeratedAt' => null,
                'expectedUpdatedAt' => $proposal->getUpdatedAt()?->format(format: \DATE_ATOM),
            ]]
        );
        $proposal->setTrashedReason(trashedReason: 'A later reason');
        $this->em->flush();

        $this->processDecisionEmails(expectedCount: 1);
        self::assertCount(1, $this->emails->messages);
        self::assertStringContainsString('First reason', (string) $this->emails->messages[0]->getHtmlBody());
        self::assertStringNotContainsString('A later reason', (string) $this->emails->messages[0]->getHtmlBody());
    }

    public function testModeratedHiddenRefusalRemainsHiddenAndEmailsTheAuthor(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $expectedUpdatedAt = $proposal->getUpdatedAt()?->format(format: \DATE_ATOM);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $reason = 'The proposal content must remain hidden.';
        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus trashedReason } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'TRASHED_NOT_VISIBLE',
                'trashedReason' => $reason,
                'expectedModeratedAt' => null,
                'expectedUpdatedAt' => $expectedUpdatedAt,
            ]]
        );

        self::assertSame('TRASHED_NOT_VISIBLE', $result['changeProposalPublicationStatus']['proposal']['publicationStatus']);
        self::assertSame($reason, $result['changeProposalPublicationStatus']['proposal']['trashedReason']);
        $this->processDecisionEmails(expectedCount: 1);
        self::assertCount(1, $this->emails->messages);
        $email = $this->emails->messages[0];
        self::assertSame($proposal->getAuthor()->getEmail(), $email->getTo()[0]->getAddress());
        self::assertStringContainsString($reason, (string) $email->getHtmlBody());
        self::assertStringNotContainsString('moderation.notification.contribution', (string) $email->getHtmlBody());
    }

    public function testModerationDeletionAfterModerationUpdatesTheModerationAudit(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $expectedUpdatedAt = $proposal->getUpdatedAt()?->format(format: \DATE_ATOM);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        $initialModerator = $this->em->getRepository(User::class)->find(id: 'user1');
        self::assertInstanceOf(User::class, $admin);
        self::assertInstanceOf(User::class, $initialModerator);
        $this->em->getConnection()->executeStatement(
            sql: 'UPDATE proposal SET published = 1, publishedAt = NOW(), moderated_at = :moderatedAt, moderated_by_id = :moderatedBy WHERE id = :proposalId',
            params: [
                'moderatedAt' => '2026-01-02 03:04:05',
                'moderatedBy' => $initialModerator->getId(),
                'proposalId' => $proposal->getId(),
            ]
        );
        $this->em->clear();
        $this->browser->loginUser(user: $admin);

        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'TRASHED_NOT_VISIBLE',
                'trashedReason' => 'Ordinary deletion after publication',
                'expectedModeratedAt' => '2026-01-02T03:04:05+01:00',
            ]]
        );

        self::assertSame('TRASHED_NOT_VISIBLE', $result['changeProposalPublicationStatus']['proposal']['publicationStatus']);
        $this->processDecisionEmails(expectedCount: 1);
        self::assertCount(1, $this->emails->messages);

        $this->em->clear();
        $deletedProposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $deletedProposal);
        self::assertSame($admin->getId(), $deletedProposal->getModeratedBy()?->getId());
        self::assertGreaterThan('2026-01-02 03:04:05', $deletedProposal->getModeratedAt()?->format(format: 'Y-m-d H:i:s'));
    }

    public function testRestoringAnAcceptedThenDeletedProposalEmailsTheAuthor(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        $initialModerator = $this->em->getRepository(User::class)->find(id: 'user1');
        self::assertInstanceOf(User::class, $admin);
        self::assertInstanceOf(User::class, $initialModerator);
        $this->em->getConnection()->executeStatement(
            sql: "UPDATE proposal SET published = 1, publishedAt = NOW(), trashed_status = 'invisible', trashed_reason = 'Ordinary deletion', moderated_at = :moderatedAt, moderated_by_id = :moderatedBy WHERE id = :proposalId",
            params: [
                'proposalId' => $proposal->getId(),
                'moderatedAt' => '2026-01-02 03:04:05',
                'moderatedBy' => $initialModerator->getId(),
            ]
        );
        $this->em->clear();
        $this->browser->loginUser(user: $admin);

        $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'PUBLISHED',
                'expectedModeratedAt' => '2026-01-02T03:04:05+01:00',
            ]]
        );

        $this->processDecisionEmails(expectedCount: 1);
        self::assertCount(1, $this->emails->messages);

        $this->em->clear();
        $restoredProposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $restoredProposal);
        self::assertSame($admin->getId(), $restoredProposal->getModeratedBy()?->getId());
        self::assertGreaterThan('2026-01-02 03:04:05', $restoredProposal->getModeratedAt()?->format(format: 'Y-m-d H:i:s'));
    }

    /** @dataProvider decisionTransitions */
    public function testOnlyActualModerationDecisionChangesNotifyTheAuthor(?string $previousTrashStatus, string $nextStatus, ?string $expectedTitle): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $id = $proposal->getId();
        $authorEmail = $proposal->getAuthor()->getEmail();
        $this->em->getConnection()->executeStatement(
            sql: 'UPDATE proposal SET published = 1, publishedAt = NOW(), trashed_status = :trashStatus, trashed_reason = :reason, moderated_at = :moderatedAt, moderated_by_id = :moderator WHERE id = :id',
            params: ['trashStatus' => $previousTrashStatus, 'reason' => 'Initial reason', 'moderatedAt' => '2026-01-02 03:04:05', 'moderator' => 'userAdmin', 'id' => $id]
        );
        $this->em->clear();
        $this->browser->loginUser(user: $this->em->find(className: User::class, id: 'userAdmin'));

        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $id),
                'publicationStatus' => $nextStatus,
                'trashedReason' => 'Updated reason',
                'expectedModeratedAt' => '2026-01-02T03:04:05+01:00',
            ]]
        );

        self::assertSame($nextStatus, $result['changeProposalPublicationStatus']['proposal']['publicationStatus']);
        self::assertCount(0, $this->emails->messages);
        $envelopes = $this->asyncTransport->getSent();
        self::assertCount(null === $expectedTitle ? 0 : 1, $envelopes);
        if ($envelopes) {
            $message = $envelopes[0]->getMessage();
            self::assertInstanceOf(ProposalModerationDecisionEmailMessage::class, $message);
            self::assertSame($id, $message->proposalId);
            self::assertSame($nextStatus, $message->publicationStatus);
            self::assertSame('Updated reason', $message->reason);
        }
        $this->processDecisionEmails(expectedCount: null === $expectedTitle ? 0 : 1);
        self::assertCount(null === $expectedTitle ? 0 : 1, $this->emails->messages);
        if (null !== $expectedTitle) {
            $email = $this->emails->messages[0];
            self::assertSame($authorEmail, $email->getTo()[0]->getAddress());
            self::assertStringContainsString($expectedTitle, (string) $email->getHtmlBody());
            if ('PUBLISHED' !== $nextStatus) {
                self::assertStringContainsString('Updated reason', (string) $email->getHtmlBody());
            }
        }
    }

    /** @return iterable<string, array{?string, string, ?string}> */
    public static function decisionTransitions(): iterable
    {
        yield 'publication to visible trash' => [null, 'TRASHED', 'admin.proposal.moderation.refusal.title-'];

        yield 'publication to hidden trash' => [null, 'TRASHED_NOT_VISIBLE', 'admin.proposal.moderation.refusal.title-'];

        yield 'visible trash to publication' => ['visible', 'PUBLISHED', 'front.proposal-vote.confirmation-title'];

        yield 'hidden trash to publication' => ['invisible', 'PUBLISHED', 'front.proposal-vote.confirmation-title'];

        yield 'visible to hidden trash' => ['visible', 'TRASHED_NOT_VISIBLE', 'admin.proposal.moderation.refusal.title-'];

        yield 'hidden to visible trash' => ['invisible', 'TRASHED', 'admin.proposal.moderation.refusal.title-'];

        yield 'publication unchanged' => [null, 'PUBLISHED', null];

        yield 'visible trash unchanged' => ['visible', 'TRASHED', null];

        yield 'hidden trash unchanged' => ['invisible', 'TRASHED_NOT_VISIBLE', null];
    }

    public function testPublishingEmailSubmissionDraftDoesNotSendModerationDecisionEmail(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $proposal->setDraft(draft: true)->setConsentInternalCommunicationToken(consentInternalCommunicationToken: 'email-submission-token');
        $this->em->flush();
        $this->browser->loginUser(user: $this->em->find(className: User::class, id: 'userAdmin'));

        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'PUBLISHED',
                'expectedModeratedAt' => null,
            ]]
        );

        self::assertSame('PUBLISHED', $result['changeProposalPublicationStatus']['proposal']['publicationStatus']);
        self::assertCount(0, $this->asyncTransport->getSent());
        self::assertCount(0, $this->emails->messages);
        self::assertSame([['type' => 'proposal_collect_email_published', 'body' => ['proposalId' => $proposal->getId()]]], $this->messages);
    }

    public function testModeratedPublicationEmailsTheAuthor(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $expectedUpdatedAt = $proposal->getUpdatedAt()?->format(format: \DATE_ATOM);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'PUBLISHED',
                'expectedModeratedAt' => null,
                'expectedUpdatedAt' => $expectedUpdatedAt,
            ]]
        );

        self::assertSame('PUBLISHED', $result['changeProposalPublicationStatus']['proposal']['publicationStatus']);
        $this->processDecisionEmails(expectedCount: 1);
        self::assertCount(1, $this->emails->messages);
        $email = $this->emails->messages[0];
        self::assertSame($proposal->getAuthor()->getEmail(), $email->getTo()[0]->getAddress());
        self::assertStringContainsString($proposal->getAuthor()->getDisplayName(), (string) $email->getHtmlBody());
        self::assertStringContainsString('href=', (string) $email->getHtmlBody());
        self::assertStringNotContainsString('proposalEditUrl', (string) $email->getHtmlBody());
    }

    public function testPublishingAnAlreadyPublishedModeratedProposalDoesNotEmailTheAuthorAgain(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $this->em->getConnection()->executeStatement(
            sql: 'UPDATE proposal SET published = 1, publishedAt = NOW() WHERE id = :proposalId',
            params: ['proposalId' => $proposal->getId()]
        );
        $this->em->clear();

        $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'PUBLISHED',
                'expectedModeratedAt' => null,
            ]]
        );

        self::assertCount(0, $this->asyncTransport->getSent());
        self::assertCount(0, $this->emails->messages);
    }

    public function testRestoringARefusedProposalEmailsTheAuthorAgain(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $authorEmail = $proposal->getAuthor()->getEmail();
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $initialModerator = $this->em->getRepository(User::class)->find(id: 'user1');
        self::assertInstanceOf(User::class, $initialModerator);
        $this->em->getConnection()->executeStatement(
            sql: "UPDATE proposal SET published = 1, publishedAt = NOW(), trashed_status = 'visible', trashed_reason = 'Initial refusal', moderated_at = :moderatedAt, moderated_by_id = :moderatedBy WHERE id = :proposalId",
            params: [
                'proposalId' => $proposal->getId(),
                'moderatedAt' => '2026-01-02 03:04:05',
                'moderatedBy' => $initialModerator->getId(),
            ]
        );
        $this->em->clear();

        $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'PUBLISHED',
                'expectedModeratedAt' => '2026-01-02T03:04:05+01:00',
            ]]
        );

        $this->processDecisionEmails(expectedCount: 1);
        self::assertCount(1, $this->emails->messages);
        self::assertSame($authorEmail, $this->emails->messages[0]->getTo()[0]->getAddress());

        $this->em->clear();
        $restoredProposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $restoredProposal);
        self::assertSame($admin->getId(), $restoredProposal->getModeratedBy()?->getId());
        self::assertGreaterThan('2026-01-02 03:04:05', $restoredProposal->getModeratedAt()?->format(format: 'Y-m-d H:i:s'));
    }

    /**
     * @dataProvider moderatedTrashedStatuses
     */
    public function testRepublishingAModeratedRefusalClearsItsReason(string $trashedStatus): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $this->em->getConnection()->executeStatement(
            sql: 'UPDATE proposal SET published = 1, publishedAt = NOW(), trashed_status = :trashedStatus, trashed_reason = :reason WHERE id = :proposalId',
            params: [
                'trashedStatus' => $trashedStatus,
                'reason' => 'Initial refusal reason',
                'proposalId' => $proposal->getId(),
            ]
        );
        $this->em->clear();

        $result = $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus trashedReason } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'PUBLISHED',
                'expectedModeratedAt' => null,
            ]]
        );

        self::assertSame('PUBLISHED', $result['changeProposalPublicationStatus']['proposal']['publicationStatus']);
        self::assertNull($result['changeProposalPublicationStatus']['proposal']['trashedReason']);

        $this->em->clear();
        $republishedProposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $republishedProposal);
        self::assertNull($republishedProposal->getTrashedReason());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function moderatedTrashedStatuses(): iterable
    {
        yield 'visible content' => ['visible'];

        yield 'hidden content' => ['invisible'];
    }

    public function testNonModeratedPublicationDoesNotEmailTheAuthor(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: false);
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $this->graphql(
            query: 'mutation($input: ChangeProposalPublicationStatusInput!) { changeProposalPublicationStatus(input: $input) { proposal { publicationStatus } } }',
            variables: ['input' => [
                'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
                'publicationStatus' => 'PUBLISHED',
            ]]
        );

        self::assertCount(0, $this->emails->messages);
    }

    public function testDisablingModerationPublishesPendingProposalAndEmailsItsAuthorWithModerationAudit(): void
    {
        $proposal = $this->prepareProposal(proposalId: 'proposal1', requiresPriorModeration: true);
        $this->em->getConnection()->executeStatement(
            sql: 'UPDATE step SET is_proposal_moderation_enabled = 1 WHERE id = :stepId',
            params: ['stepId' => 'collectstep1']
        );
        $admin = $this->em->getRepository(User::class)->find(id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin);

        $result = $this->graphql(
            query: 'mutation($input: UpdateCollectStepInput!) { updateCollectStep(input: $input) { collectStep { isProposalModerationEnabled } } }',
            variables: ['input' => [
                'stepId' => GlobalId::toGlobalId(type: 'CollectStep', id: 'collectstep1'),
                'label' => 'updated label',
                'body' => 'updated body',
                'bodyUsingJoditWysiwyg' => false,
                'timeless' => false,
                'startAt' => '2015-01-01 00:00:00',
                'endAt' => '2060-01-01 00:00:00',
                'customCode' => '',
                'metaDescription' => '',
                'isEnabled' => true,
                'allowAuthorsToAddNews' => false,
                'defaultSort' => 'RANDOM',
                'mainView' => 'LIST',
                'proposalForm' => 'proposalForm1',
                'defaultStatus' => null,
                'statuses' => [],
                'votesHelpText' => null,
                'votesLimit' => null,
                'votesMin' => null,
                'votesRanking' => false,
                'voteThreshold' => null,
                'publishedVoteDate' => null,
                'voteType' => 'DISABLED',
                'budget' => null,
                'requirements' => [],
                'requirementsReason' => null,
                'secretBallot' => false,
                'proposalArchivedTime' => 0,
                'proposalArchivedUnitTime' => 'MONTHS',
                'isCollectByEmailEnabled' => false,
                'isVocalContributionEnabled' => false,
                'isProposalModerationEnabled' => false,
                'preventProposalDelete' => false,
                'preventProposalEdit' => false,
                'actionButtonLabel' => 'VOTE',
                'voteButtonIcon' => 'THUMB_UP',
                'confirmPublishPendingProposals' => true,
            ]]
        );

        self::assertFalse($result['updateCollectStep']['collectStep']['isProposalModerationEnabled']);
        self::assertCount(1, $this->emails->messages);
        self::assertSame($proposal->getAuthor()->getEmail(), $this->emails->messages[0]->getTo()[0]->getAddress());

        $this->em->clear();
        $publishedProposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertInstanceOf(Proposal::class, $publishedProposal);
        self::assertTrue($publishedProposal->isPublished());
        self::assertSame($admin->getId(), $publishedProposal->getModeratedBy()?->getId());
        self::assertNotNull($publishedProposal->getModeratedAt());
    }

    protected function configureMailer(): void
    {
        parent::configureMailer();
        $this->asyncTransport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.async', service: $this->asyncTransport);
    }

    private function processDecisionEmails(int $expectedCount): void
    {
        $envelopes = $this->asyncTransport->getSent();
        self::assertCount($expectedCount, $envelopes);
        foreach ($envelopes as $envelope) {
            self::assertInstanceOf(ProposalModerationDecisionEmailMessage::class, $envelope->getMessage());
            self::getContainer()->get(id: MessageBusInterface::class)->dispatch($envelope->with(new ReceivedStamp(transportName: 'async')));
        }
        $this->asyncTransport->reset();
    }

    private function prepareProposal(string $proposalId, bool $requiresPriorModeration): Proposal
    {
        $this->em->getConnection()->executeStatement(
            sql: 'UPDATE proposal SET requires_prior_moderation = :requiresPriorModeration, published = 0, publishedAt = NULL, is_draft = 0, is_archived = 0, trashed_status = NULL, trashed_reason = NULL, deleted_at = NULL, moderated_at = NULL, moderated_by_id = NULL WHERE id = :proposalId',
            params: ['requiresPriorModeration' => $requiresPriorModeration, 'proposalId' => $proposalId],
            types: ['requiresPriorModeration' => \PDO::PARAM_BOOL]
        );
        $this->em->clear();

        $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
        self::assertInstanceOf(Proposal::class, $proposal);

        return $proposal;
    }
}
