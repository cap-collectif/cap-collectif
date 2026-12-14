<?php

namespace Capco\Tests\Notifier;

use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\UserInviteEmailMessage;
use Capco\AppBundle\Notifier\MagicLinkNotifier;
use Capco\AppBundle\Notifier\Organization\OrganizationMemberNotifier;
use Capco\AppBundle\Notifier\Participant\ParticipantNotifier;
use Capco\AppBundle\Notifier\ParticipantConsentInternalCommunicationEmailNotifier;
use Capco\AppBundle\Notifier\UserInviteEmailMessageNotifier;
use Capco\AppBundle\Notifier\UserNotifier;
use Capco\Tests\Command\MailerSnapshotCommandTestCase;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks notification content and recipients through public notifier APIs with real templates and SQL rollback.
 */
class AccountAndParticipationEmailTest extends MailerSnapshotCommandTestCase
{
    /** @dataProvider accountActionEmails */
    public function testAccountActionEmailContainsItsOwnLink(string $method, string $token): void
    {
        $user = $this->entity(class: User::class, id: 'user514');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: UserNotifier::class)->{$method}($user);

        self::assertCount(1, $emails->messages);
        $this->assertMessage(message: $emails->messages[0], recipient: $user->getEmail(), linkFragment: $token);
    }

    /** @return iterable<string, array{string, string}> */
    public static function accountActionEmails(): iterable
    {
        yield 'registration' => ['sendConfirmationEmailMessage', 'check-my-email-token-with-more-characters-1'];

        yield 'password reset' => ['sendResettingEmailMessage', 'reset-my-password-token'];
    }

    public function testRegistrationWithoutConfirmationTokenDoesNotSendEmail(): void
    {
        $user = $this->entity(class: User::class, id: 'user1');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: UserNotifier::class)->sendConfirmationEmailMessage($user);

        self::assertCount(0, $emails->messages);
    }

    public function testEmailChangeSendsDifferentMessagesToNewAndOldAddresses(): void
    {
        $user = $this->entity(class: User::class, id: 'user515');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: UserNotifier::class)->newEmailConfirmation($user);

        self::assertCount(2, $emails->messages);
        $this->assertMessage(message: $emails->getMessageForRecipient(recipient: 'new-email-to-confirm@test.com'), recipient: 'new-email-to-confirm@test.com', linkFragment: 'check-my-new-email-token');
        $oldAddressMessage = $emails->getMessageForRecipient(recipient: 'user_updating_email@test.com');
        $this->assertMessage(message: $oldAddressMessage, recipient: 'user_updating_email@test.com');
        self::assertStringNotContainsString('check-my-new-email-token', (string) $oldAddressMessage->getHtmlBody());
    }

    public function testEmailChangeWithoutNewAddressDoesNotSendEmail(): void
    {
        $user = $this->entity(class: User::class, id: 'user1');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: UserNotifier::class)->newEmailConfirmation($user);

        self::assertCount(0, $emails->messages);
    }

    public function testStepReminderContainsConfirmationLinkAndProjectTitle(): void
    {
        $user = $this->entity(class: User::class, id: 'user_not_confirmed');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: UserNotifier::class)->remindingEmailConfirmationBeforeStepEnd(
            $user->getEmail(),
            $user->getUsername(),
            'https://capco.dev/confirm-step',
            'Projet à confirmer'
        );

        self::assertCount(1, $emails->messages);
        $this->assertMessage(message: $emails->messages[0], recipient: $user->getEmail(), linkFragment: 'https://capco.dev/confirm-step');
        self::assertStringContainsString('Projet à confirmer', (string) $emails->messages[0]->getHtmlBody());
    }

    public function testParticipationReminderContainsAccountConfirmationToken(): void
    {
        $user = $this->entity(class: User::class, id: 'user_not_confirmed');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: UserNotifier::class)->onAccountConfirmationParticipation($user);

        self::assertCount(1, $emails->messages);
        $this->assertMessage(message: $emails->messages[0], recipient: $user->getEmail(), linkFragment: $user->getConfirmationToken());
    }

    /** @dataProvider magicLinkVariants */
    public function testMagicLinkVariantHasExpectedBusinessContent(string $variant, string $expectedText): void
    {
        $user = $this->entity(class: User::class, id: 'user5');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: MagicLinkNotifier::class)->sendEmail($user, 'https://capco.dev/magic?token=known-token', $variant);

        self::assertCount(1, $emails->messages);
        $this->assertMessage(message: $emails->messages[0], recipient: $user->getEmail(), linkFragment: 'https://capco.dev/magic?token=known-token');
        self::assertStringContainsString($expectedText, (string) $emails->messages[0]->getHtmlBody());
    }

    /** @return iterable<string, array{string, string}> */
    public static function magicLinkVariants(): iterable
    {
        yield 'standard' => ['DEFAULT', 'magic-link-email-body'];

        yield 'detected account' => ['ACCOUNT_DETECTED', 'magic-link-account-detected-body-1'];
    }

    /** @dataProvider userInvitationScenarios */
    public function testUserInvitationContainsAcceptanceLink(string $messageId, string $recipient, string $token): void
    {
        $emails = $this->captureEmails();
        $notifier = self::getContainer()->get(id: UserInviteEmailMessageNotifier::class);
        $invitationMessage = $this->entity(class: UserInviteEmailMessage::class, id: $messageId);

        if ('remEmailMessage' === $messageId) {
            $notifier->onNewInvitation($invitationMessage);
        } else {
            $notifier->onNewInvitationByOrganization($invitationMessage);
        }

        self::assertCount(1, $emails->messages);
        $this->assertMessage(message: $emails->messages[0], recipient: $recipient, linkFragment: '/invitation?token=' . $token);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function userInvitationScenarios(): iterable
    {
        yield 'platform invitation' => ['remEmailMessage', 'rem@chan.com', 'oniiiichaaan'];

        yield 'organization invitation to register' => ['organizationInvitationMessage', 'toto@cap-collectif.com', 'organizationInvitationToken'];
    }

    public function testExistingOrganizationMemberInvitationContainsAcceptanceLink(): void
    {
        $invitation = $this->entity(class: PendingOrganizationInvitation::class, id: 'inviteWelcomatic');
        $emails = $this->captureEmails();

        self::getContainer()->get(id: OrganizationMemberNotifier::class)->onNewInvitation($invitation);

        self::assertCount(1, $emails->messages);
        $this->assertMessage(message: $emails->messages[0], recipient: $invitation->getUser()->getEmail(), linkFragment: 'token1');
    }

    public function testParticipantWithoutNewEmailDoesNotReceiveConfirmation(): void
    {
        $participant = $this->entity(class: Participant::class, id: 'participant1');
        $participant->setNewEmailToConfirm(null);
        $emails = $this->captureEmails();

        self::getContainer()->get(id: ParticipantNotifier::class)->sendEmailConfirmation(
            $participant,
            'https://capco.dev/after-confirmation',
            'cookie-value'
        );

        self::assertCount(0, $emails->messages);
    }

    public function testParticipantNewEmailReceivesConfirmationToken(): void
    {
        $participant = $this->entity(class: Participant::class, id: 'participant1');
        $emails = $this->captureEmails();
        $notifier = self::getContainer()->get(id: ParticipantNotifier::class);

        $participant->setNewEmailToConfirm('participant-new@example.com');
        $participant->setNewEmailConfirmationToken('participant-confirmation-token');
        $notifier->sendEmailConfirmation($participant, 'https://capco.dev/after-confirmation', 'cookie-value');

        self::assertCount(1, $emails->messages);
        $this->assertMessage(message: $emails->messages[0], recipient: 'participant-new@example.com', linkFragment: 'participant-confirmation-token');
    }

    /** @dataProvider consentScenarios */
    public function testConsentNotificationContainsTheActionLink(bool $consent, string $linkFragment): void
    {
        $emails = $this->captureEmails();
        $notifier = self::getContainer()->get(id: ParticipantConsentInternalCommunicationEmailNotifier::class);

        if ($consent) {
            $notifier->sendRegisterEmail('participant@example.com', 'https://capco.dev/?participationCookies=cookie-value');
        } else {
            $notifier->sendConfirmConsentInternalCommunicationEmail('participant@example.com', 'https://capco.dev/consent?token=consent-token');
        }

        self::assertCount(1, $emails->messages);
        $this->assertMessage(message: $emails->messages[0], recipient: 'participant@example.com', linkFragment: $linkFragment);
    }

    /** @return iterable<string, array{bool, string}> */
    public static function consentScenarios(): iterable
    {
        yield 'confirmation required' => [false, 'consent-token'];

        yield 'already consented' => [true, 'participationCookies'];
    }

    /** @param class-string $class */
    private function entity(string $class, string $id): object
    {
        $entity = $this->entityManager->getRepository($class)->find(id: $id);
        self::assertInstanceOf($class, $entity);

        return $entity;
    }

    private function assertMessage(Email $message, string $recipient, ?string $linkFragment = null): void
    {
        $transform = static fn (Address $address): string => $address->getAddress();

        $mappedValues = [];

        foreach ($message->getTo() as $key => $address) {
            $mappedValues[$key] = $transform(address: $address);
        }

        self::assertSame([$recipient], $mappedValues);
        self::assertNotEmpty($message->getFrom());
        self::assertNotEmpty($message->getSubject());
        self::assertNotEmpty($message->getHtmlBody());
        if (null !== $linkFragment) {
            self::assertStringContainsString($linkFragment, html_entity_decode(string: (string) $message->getHtmlBody()));
        }
    }
}
