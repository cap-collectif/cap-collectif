<?php

namespace Capco\Tests\Mailer;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\AbstractMessage;
use Capco\AppBundle\Mailer\Message\Contribution\ContributionModerationMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPendingAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalModerationPublicationMessage;
use Capco\AppBundle\Mailer\SenderEmailResolver;
use Capco\AppBundle\Manager\TokenManager;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks localized outbound emails and recipient isolation with real messages and a mailer boundary double.
 */
class MailerServiceTest extends TestCase
{
    /** @dataProvider moderationEmails */
    public function testModerationFooterIsInsideTheEmailAndUsesTheActualRecipient(string $messageClass, string $kind): void
    {
        $sentEmails = [];
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::exactly(2))->method('send')->willReturnCallback(static function (RawMessage $message) use (&$sentEmails): void {
            $sentEmails[] = clone $message;
        });
        $translator = new Translator(locale: 'fr-FR');
        $translator->addLoader(format: 'xlf', loader: new XliffFileLoader());
        $translator->addResource(format: 'xlf', resource: __DIR__ . '/../../translations/CapcoAppBundle+intl-icu.fr-FR.xlf', locale: 'fr-FR', domain: 'CapcoAppBundle+intl-icu');
        $templateDir = __DIR__ . '/../../src/Capco/AppBundle/Mailer/templates/';
        $twig = new Environment(loader: new ArrayLoader(templates: [
            ProposalModerationPendingAdminMessage::TEMPLATE => file_get_contents(filename: $templateDir . 'Proposal/notifyModerationPendingAdmin.html.twig'),
            ProposalModerationPublicationMessage::TEMPLATE => file_get_contents(filename: $templateDir . 'Proposal/notifyModerationPublication.html.twig'),
            ContributionModerationMessage::TEMPLATE => file_get_contents(filename: $templateDir . 'notifyModeration.html.twig'),
            '@CapcoMail/Proposal/contributionCard.html.twig' => file_get_contents(filename: $templateDir . 'Proposal/contributionCard.html.twig'),
            '@CapcoMail/Proposal/moderationPreheader.html.twig' => file_get_contents(filename: $templateDir . 'Proposal/moderationPreheader.html.twig'),
            '@CapcoMail/standardLayoutNew.html.twig' => file_get_contents(filename: $templateDir . 'standardLayoutNew.html.twig'),
        ]), options: ['autoescape' => 'html', 'strict_variables' => true]);
        $twig->addFilter(filter: new TwigFilter(name: 'trans', callable: static fn (string $key, array $parameters, string $domain, string $locale): string => $translator->trans(id: $key, parameters: $parameters, domain: $domain, locale: $locale)));
        $twig->addFilter(filter: new TwigFilter(name: 'localizeddate', callable: static fn () => 'date'));
        $twig->addFunction(function: new TwigFunction(name: 'app_logo_url', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'capco_site_color_value', callable: static fn () => null));
        $twig->addFunction(function: new TwigFunction(name: 'media_public_url', callable: static fn () => ''));
        $twig->addFunction(function: new TwigFunction(name: 'asset', callable: static fn (string $path): string => $path));

        $proposal = [
            'title' => 'Titre', 'summary' => 'Résumé', 'body' => 'Texte', 'createdAt' => new \DateTimeImmutable(),
            'step' => ['title' => 'Dépôt <test>', 'preventProposalDelete' => true, 'project' => ['title' => 'Projet & test']],
            'media' => null, 'trashedReason' => 'Motif',
        ];
        $contribution = $proposal;
        if ('comment' === $kind || 'opinion' === $kind) {
            $contribution = $this->createMock('comment' === $kind ? ProposalComment::class : Opinion::class);
            $contribution->method('__toString')->willReturn('Contribution');
            $contribution->method('getTrashedReason')->willReturn('Motif');
        }
        $vars = [
            'proposal' => $proposal, 'contribution' => $contribution, 'objectType' => \is_array(value: $contribution) ? 'PETITION' : null,
            'username' => 'Auteur', 'siteName' => 'Plateforme test', 'platformName' => 'Plateforme test',
            'baseUrl' => 'https://example.test/', 'siteUrl' => 'https://example.test/', 'timezone' => 'Europe/Paris',
            'proposalUrl' => 'https://example.test/proposal', 'adminUrl' => 'https://example.test/admin', 'trashUrl' => null,
        ];
        $message = new $messageClass('first@example.test', 'subject', [], $messageClass::TEMPLATE, $vars);
        $message->addRecipient('second@example.test', 'fr-FR');
        $message->setSenderEmail('sender@example.test');
        $message->setFooterTemplate($messageClass::FOOTER);
        $message->setFooterTemplateVars($messageClass::getMyFooterVars('first@example.test', 'Plateforme test', 'https://example.test/'));
        $siteParams = $this->createStub(SiteParameterResolver::class);
        $siteParams->method('getDefaultLocale')->willReturn('fr-FR');
        $service = new MailerService(mailer: $mailer, templating: $twig, translator: $translator, siteParams: $siteParams, router: $this->createStub(RouterInterface::class), senderEmailResolver: $this->createStub(SenderEmailResolver::class), tokenManager: $this->createStub(TokenManager::class));

        self::assertTrue($service->sendMessage(message: $message));
        foreach (['first@example.test', 'second@example.test'] as $index => $recipient) {
            $email = $sentEmails[$index];
            self::assertSame([$recipient], self::addresses(addresses: $email->getTo()));
            $html = $email->getHtmlBody();
            self::assertIsString($html);
            if (\in_array(needle: $kind, haystack: ['admin', 'publication', 'proposal'], strict: true)) {
                self::assertStringContainsString('Projet « Projet &amp; test », étape « Dépôt &lt;test&gt; ».', $html);
                self::assertLessThan(strpos(haystack: $html, needle: '<div align="center"'), strpos(haystack: $html, needle: 'Projet « Projet &amp; test »'));
                self::assertStringContainsString('display:none;max-height:0;overflow:hidden;mso-hide:all', $html);
            } else {
                self::assertStringNotContainsString('Projet « Projet &amp; test »', $html);
            }
            self::assertSame(1, substr_count(haystack: $html, needle: 'id="footer-mail"'));
            self::assertStringEndsWith('</html>', trim(string: $html));
            $document = new \DOMDocument();
            @$document->loadHTML(source: '<?xml encoding="utf-8" ?>' . $html);
            $xpath = new \DOMXPath(document: $document);
            $footers = $xpath->query(expression: '//*[@id="footer-mail"]');
            self::assertSame(1, $footers->length);
            self::assertSame(1, $xpath->query(expression: '//*[@id="footer-mail"]//td[contains(@style, "text-align: center")]')->length);
            $footer = $footers->item(index: 0)->textContent;
            self::assertSame(1, substr_count(haystack: $footer, needle: 'Propulsé par'));
            self::assertStringNotContainsString('{to}', $footer);
            self::assertStringNotContainsString('{sitename}', $footer);
            self::assertStringNotContainsString('{siteUrl}', $footer);
            if ('admin' === $kind) {
                self::assertStringContainsString('Vous recevez ce message car votre adresse reçoit les notifications de la plateforme.', $footer);
                self::assertStringNotContainsString($recipient, $footer);
                self::assertStringNotContainsString(0 === $index ? 'second@example.test' : 'first@example.test', $footer);
                self::assertStringContainsString('Plateforme test', $footer);
                self::assertSame(0, $xpath->query(expression: '//*[@id="footer-mail"]//a[@href="https://example.test/"]')->length);
            } elseif (\in_array(needle: $kind, haystack: ['publication', 'proposal'], strict: true)) {
                self::assertStringContainsString('Ce message vous a été adressé automatiquement car vous avez participé sur', $footer);
                self::assertStringNotContainsString('Ce message vous a été adressé automatiquement par', $footer);
                self::assertStringContainsString('Plateforme test', $footer);
                self::assertSame(0, $xpath->query(expression: '//*[@id="footer-mail"]//a[@href="https://example.test/"]')->length);
            } else {
                self::assertStringContainsString('Ce message vous a été adressé automatiquement par', $footer);
                self::assertStringContainsString('Plateforme test', $footer);
                self::assertSame(1, $xpath->query(expression: '//*[@id="footer-mail"]//a[@href="https://example.test/"]')->length);
            }
        }
    }

    /** @return iterable<string, array{class-string, string}> */
    public static function moderationEmails(): iterable
    {
        yield 'notification admin' => [ProposalModerationPendingAdminMessage::class, 'admin'];

        yield 'publication' => [ProposalModerationPublicationMessage::class, 'publication'];

        yield 'refus proposition' => [ContributionModerationMessage::class, 'proposal'];

        yield 'refus commentaire' => [ContributionModerationMessage::class, 'comment'];

        yield 'refus avis' => [ContributionModerationMessage::class, 'opinion'];
    }

    public function testSendsLocalizedMessagesWithoutAccumulatingRecipientsAndPreservesHeaders(): void
    {
        $sentEmails = [];
        $mailer = $this->createMock(MailerInterface::class);
        $mailer
            ->expects(self::exactly(2))
            ->method('send')
            ->willReturnCallback(static function (RawMessage $message) use (&$sentEmails): void {
                self::assertInstanceOf(Email::class, $message);
                $sentEmails[] = clone $message;
            })
        ;
        $translator = $this->createStub(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnCallback(static fn (
                string $id,
                array $parameters = [],
                ?string $domain = null,
                ?string $locale = null
            ): string => $id . '-' . $locale)
        ;
        $message = new class(recipientEmail: 'alice@example.com', locale: 'fr-FR', recipientName: 'Alice', subject: 'subject.key', subjectVars: [], template: 'body.key', templateVars: [], senderEmail: 'sender@example.com', senderName: 'Cap Collectif', replyTo: 'reply@example.com') extends AbstractMessage {};
        $message->addRecipient(recipientEmail: 'bob@example.com', locale: 'en-GB', recipientName: 'Bob');
        $message->setCC(cc: ['cc@example.com']);
        $message->setBcc(bcc: ['bcc@example.com']);

        $mailerService = new MailerService(
            mailer: $mailer,
            templating: $this->createStub(Environment::class),
            translator: $translator,
            siteParams: $this->createStub(SiteParameterResolver::class),
            router: $this->createStub(RouterInterface::class),
            senderEmailResolver: $this->createStub(SenderEmailResolver::class),
            tokenManager: $this->createStub(TokenManager::class)
        );

        self::assertTrue($mailerService->sendMessage(message: $message));
        self::assertCount(2, $sentEmails);
        $this->assertEmail(
            email: $sentEmails[0],
            recipientAddress: 'alice@example.com',
            recipientName: 'Alice',
            subject: 'subject.key-fr-FR',
            body: 'body.key-fr-FR'
        );
        $this->assertEmail(
            email: $sentEmails[1],
            recipientAddress: 'bob@example.com',
            recipientName: 'Bob',
            subject: 'subject.key-en-GB',
            body: 'body.key-en-GB'
        );
    }

    private function assertEmail(
        Email $email,
        string $recipientAddress,
        string $recipientName,
        string $subject,
        string $body
    ): void {
        self::assertSame(['sender@example.com'], self::addresses(addresses: $email->getFrom()));
        self::assertSame('Cap Collectif', $email->getFrom()[0]->getName());
        self::assertSame([$recipientAddress], self::addresses(addresses: $email->getTo()));
        self::assertSame($recipientName, $email->getTo()[0]->getName());
        self::assertSame(['cc@example.com'], self::addresses(addresses: $email->getCc()));
        self::assertSame(['bcc@example.com'], self::addresses(addresses: $email->getBcc()));
        self::assertSame(['reply@example.com'], self::addresses(addresses: $email->getReplyTo()));
        self::assertSame($subject, $email->getSubject());
        self::assertSame($body, $email->getHtmlBody());
    }

    /**
     * @param Address[] $addresses
     *
     * @return string[]
     */
    private static function addresses(array $addresses): array
    {
        $transform = static fn (Address $address): string => $address->getAddress();

        $mappedAddresses = [];

        foreach ($addresses as $key => $address) {
            $mappedAddresses[$key] = $transform(address: $address);
        }

        return $mappedAddresses;
    }
}
