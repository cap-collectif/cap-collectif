<?php

namespace Capco\Tests\MessageHandler;

use Capco\AppBundle\Mailer\SenderEmailResolver;
use Capco\AppBundle\Message\ExportReadyEmailMessage;
use Capco\AppBundle\MessageHandler\ExportReadyEmailMessageHandler;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks outbound export email metadata and transport failure propagation without asserting internal call counts.
 */
class ExportReadyEmailMessageHandlerTest extends TestCase
{
    public function testSendsExpectedExportEmail(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer
            ->expects(self::once())
            ->method('send')
            ->willReturnCallback(static function (Email $email): void {
                self::assertSame('Export ready', $email->getSubject());
                $transform = static fn (Address $address): string => $address->getAddress();

                $mappedValues = [];

                foreach ($email->getFrom() as $key => $address2) {
                    $mappedValues[$key] = $transform(address: $address2);
                }

                self::assertSame(
                    ['sender@example.com'],
                    $mappedValues
                );
                self::assertSame('Cap Collectif', $email->getFrom()[0]->getName());
                $transform = static fn (Address $address): string => $address->getAddress();

                $mappedValues2 = [];

                foreach ($email->getTo() as $key => $address2) {
                    $mappedValues2[$key] = $transform(address: $address2);
                }

                self::assertSame(
                    ['recipient@example.com'],
                    $mappedValues2
                );
                self::assertSame('recipient@example.com', $email->getTo()[0]->getName());
                self::assertSame('<p>Export ready</p>', $email->getHtmlBody());
            })
        ;
        $twig = $this->createStub(Environment::class);
        $twig
            ->method('render')
            ->with('@CapcoMail/exportReadyEmail.html.twig', [
                'downloadUrl' => 'https://example.com/export.csv?token=abc&fromEmail=true',
                'fileName' => 'export.csv',
                'siteName' => 'Cap Collectif',
                'baseUrl' => 'https://example.com/',
                'user_locale' => 'en-GB',
                'username' => 'Ada',
            ])
            ->willReturn('<p>Export ready</p>')
        ;
        $translator = $this->createStub(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->with(
                'export.email.subject',
                ['platformName' => 'Cap Collectif'],
                'CapcoAppBundle',
                'en-GB'
            )
            ->willReturn('Export ready')
        ;
        $siteParameterResolver = $this->createStub(SiteParameterResolver::class);
        $siteParameterResolver
            ->method('getValue')
            ->with('global.site.fullname')
            ->willReturn('Cap Collectif')
        ;
        $senderEmailResolver = $this->createStub(SenderEmailResolver::class);
        $senderEmailResolver->method('__invoke')->willReturn('sender@example.com');
        $router = $this->createStub(RouterInterface::class);
        $router
            ->method('generate')
            ->with('app_homepage', ['_locale' => 'en-GB'], RouterInterface::ABSOLUTE_URL)
            ->willReturn('https://example.com/')
        ;
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('warning');
        $handler = new ExportReadyEmailMessageHandler(
            mailer: $mailer,
            twig: $twig,
            translator: $translator,
            siteParameterResolver: $siteParameterResolver,
            senderEmailResolver: $senderEmailResolver,
            router: $router,
            logger: $logger
        );

        $handler(message: new ExportReadyEmailMessage(
            userEmail: 'recipient@example.com',
            downloadUrl: 'https://example.com/export.csv?token=abc',
            username: 'Ada',
            userLocale: 'en-GB',
            fileName: 'export.csv'
        ));
    }

    public function testRethrowsTransportFailureAfterLoggingIt(): void
    {
        $exception = new TransportException(message: 'Provider unavailable');
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->willThrowException($exception);
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('<p>Export ready</p>');
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturn('Export ready');
        $siteParameterResolver = $this->createStub(SiteParameterResolver::class);
        $siteParameterResolver->method('getValue')->willReturn('Cap Collectif');
        $senderEmailResolver = $this->createStub(SenderEmailResolver::class);
        $senderEmailResolver->method('__invoke')->willReturn('sender@example.com');
        $router = $this->createStub(RouterInterface::class);
        $router->method('generate')->willReturn('https://example.com/');
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::once())
            ->method('warning')
            ->with('Export ready email failed for recipients', [
                'recipients' => ['recipient@example.com'],
                'exception' => $exception,
            ])
        ;
        $handler = new ExportReadyEmailMessageHandler(
            mailer: $mailer,
            twig: $twig,
            translator: $translator,
            siteParameterResolver: $siteParameterResolver,
            senderEmailResolver: $senderEmailResolver,
            router: $router,
            logger: $logger
        );
        $message = new ExportReadyEmailMessage(
            userEmail: 'recipient@example.com',
            downloadUrl: 'https://example.com/export.csv',
            username: 'Ada',
            userLocale: 'en-GB',
            fileName: 'export.csv'
        );
        $this->expectExceptionObject($exception);

        $handler(message: $message);
    }
}
