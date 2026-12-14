<?php

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Mailer\Enum\RecipientType;
use Capco\AppBundle\Mailer\Model\EmailCampaignRecipient;
use Capco\AppBundle\Mailer\Recipient\MessageBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 *
 * @coversNothing
 */
final class EmailCampaignMessageBuilderTest extends TestCase
{
    public function testMessagesUseRecipientLinksAndReuseGeneratedRoutes(): void
    {
        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->expects($this->exactly(2))->method('generate')->willReturnMap([
            ['capco_app_action_token', ['token' => '_UNSUBSCRIBE_TOKEN_'], UrlGeneratorInterface::ABSOLUTE_URL, 'https://capco.test/action/_UNSUBSCRIBE_TOKEN_'],
            ['capco_app_unsubscribe_anonymous', ['token' => '_UNSUBSCRIBE_TOKEN_', 'email' => '_EMAIL_'], UrlGeneratorInterface::ABSOLUTE_URL, 'https://capco.test/unsubscribe/_UNSUBSCRIBE_TOKEN_?email=_EMAIL_'],
        ]);
        $builder = new MessageBuilder(translator: $this->createTranslator(), router: $router);
        $user = new EmailCampaignRecipient(email: 'user@example.org', type: RecipientType::User, id: 'user-id', username: 'User', locale: 'fr-FR', token: null, actionToken: 'user-token');
        $participant = new EmailCampaignRecipient(email: 'participant+test@example.org', type: RecipientType::Participant, id: 'participant-id', username: 'Participant', locale: 'en-GB', token: 'participant-token');

        $userMessage = $builder->buildOneMessage(recipientFromPage: $user, siteName: 'Site', siteUrl: 'https://capco.test');
        $participantMessage = $builder->buildOneMessage(recipientFromPage: $participant, siteName: 'Site', siteUrl: 'https://capco.test');
        $repeatedMessage = $builder->buildOneMessage(recipientFromPage: $user, siteName: 'Site', siteUrl: 'https://capco.test');

        self::assertSame(['To', 'TemplateLanguage', 'Variables'], array_keys(array: $userMessage));
        self::assertTrue($userMessage['TemplateLanguage']);
        self::assertSame([['Email' => 'user@example.org', 'Name' => 'User']], $userMessage['To']);
        self::assertSame([['Email' => 'participant+test@example.org', 'Name' => 'Participant']], $participantMessage['To']);
        self::assertSame([
            'unsubscribePart' => 'fr-FR https://capco.test/action/user-token',
            'subscribedPart' => 'fr-FR email.notification.footer.subscribe.to',
            'signaturePart' => 'fr-FR email.propulsed.by.capco',
        ], $userMessage['Variables']);
        self::assertSame([
            'unsubscribePart' => 'en-GB https://capco.test/unsubscribe/participant-token?email=participant%2Btest%40example.org',
            'subscribedPart' => 'en-GB email.notification.footer.subscribe.to',
            'signaturePart' => 'en-GB email.propulsed.by.capco',
        ], $participantMessage['Variables']);
        self::assertSame($userMessage, $repeatedMessage);
    }

    public function testRouteFailureIsPropagatedAndInitializationCanBeRetried(): void
    {
        $router = $this->createMock(UrlGeneratorInterface::class);
        $attempt = 0;
        $router->expects($this->exactly(4))->method('generate')->willReturnCallback(
            static function (string $name) use (&$attempt): string {
                ++$attempt;
                if (2 === $attempt) {
                    throw new \RuntimeException(message: 'Database unavailable');
                }

                return 'https://capco.test/' . $name . '/_UNSUBSCRIBE_TOKEN_';
            }
        );
        $builder = new MessageBuilder(translator: $this->createTranslator(), router: $router);
        $recipient = new EmailCampaignRecipient(email: 'user@example.org', type: RecipientType::User, id: 'user-id', username: 'User', locale: 'fr-FR', token: null, actionToken: 'user-token');

        $failure = null;

        try {
            $builder->buildOneMessage(recipientFromPage: $recipient, siteName: 'Site', siteUrl: 'https://capco.test');
        } catch (\RuntimeException $exception) {
            $failure = $exception;
        }
        self::assertInstanceOf(\RuntimeException::class, $failure);
        self::assertSame('Database unavailable', $failure->getMessage());

        $message = $builder->buildOneMessage(recipientFromPage: $recipient, siteName: 'Site', siteUrl: 'https://capco.test');
        self::assertSame('fr-FR https://capco.test/capco_app_action_token/user-token', $message['Variables']['unsubscribePart']);
    }

    private function createTranslator(): TranslatorInterface
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters, ?string $domain, ?string $locale): string => $locale . ' ' . (
                'click-here-to-unsubscribe' === $id ? $parameters['unsubscribeUrl'] : $id
            )
        );

        return $translator;
    }
}
