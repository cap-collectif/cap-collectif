<?php

namespace Capco\AppBundle\MessageHandler;

use Capco\AppBundle\Mailer\SenderEmailResolver;
use Capco\AppBundle\Message\ExportReadyEmailMessage;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use GuzzleHttp\Psr7\Query;
use GuzzleHttp\Psr7\Uri;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

#[AsMessageHandler(fromTransport: 'async', handles: ExportReadyEmailMessage::class)]
class ExportReadyEmailMessageHandler
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly TranslatorInterface $translator,
        private readonly SiteParameterResolver $siteParameterResolver,
        private readonly SenderEmailResolver $senderEmailResolver,
        private readonly RouterInterface $router,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ExportReadyEmailMessage $message): void
    {
        $locale = $message->getUserLocale() ?: $this->translator->getLocale();
        $siteName = $this->siteParameterResolver->getValue(key: 'global.site.fullname');
        $baseUrl = $this->router->generate(name: 'app_homepage', parameters: ['_locale' => $locale], referenceType: RouterInterface::ABSOLUTE_URL);
        $downloadUrl = $this->addEmailSourceToDownloadUrl(downloadUrl: $message->getDownloadUrl());

        $subject = $this->translator->trans(id: 'export.email.subject', parameters: [
            'platformName' => $siteName,
        ], domain: 'CapcoAppBundle', locale: $locale);

        $htmlContent = $this->twig->render(name: '@CapcoMail/exportReadyEmail.html.twig', context: [
            'downloadUrl' => $downloadUrl,
            'fileName' => $message->getFileName(),
            'siteName' => $siteName,
            'baseUrl' => $baseUrl,
            'user_locale' => $locale,
            'username' => $message->getUsername(),
        ]);

        $senderEmail = ($this->senderEmailResolver)();
        $email = (new Email())
            ->subject(subject: $subject)
            ->from(new Address(address: $senderEmail, name: (string) $siteName))
            ->to(new Address(address: $message->getUserEmail(), name: $message->getUserEmail()))
            ->html(body: $htmlContent)
        ;

        try {
            $this->mailer->send(message: $email);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->warning(message: 'Export ready email failed for recipients', context: [
                'recipients' => [$message->getUserEmail()],
                'exception' => $exception,
            ]);

            throw $exception;
        }
    }

    private function addEmailSourceToDownloadUrl(string $downloadUrl): string
    {
        $uri = new Uri(uri: $downloadUrl);
        $query = Query::parse(str: $uri->getQuery());
        $query['fromEmail'] = 'true';

        return (string) $uri->withQuery(query: Query::build(params: $query));
    }
}
