<?php

namespace Capco\Tests\Mailer;

use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\SenderEmailResolver;
use Capco\AppBundle\Manager\TokenManager;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\Tests\Command\EmailCaptureListener;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

trait EmailCaptureTrait
{
    protected function captureEmails(): EmailCaptureListener
    {
        $capture = new EmailCaptureListener();
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(eventName: MessageEvent::class, listener: $capture->onMessage(...));
        $mailer = new Mailer(transport: new NullTransport(dispatcher: $dispatcher));

        $container = self::getContainer();
        $twig = $container->get(id: Environment::class);
        \assert(assertion: $twig instanceof Environment);
        $translator = $container->get(id: TranslatorInterface::class);
        \assert(assertion: $translator instanceof TranslatorInterface);
        $siteParameterResolver = $container->get(id: SiteParameterResolver::class);
        \assert(assertion: $siteParameterResolver instanceof SiteParameterResolver);
        $router = $container->get(id: RouterInterface::class);
        \assert(assertion: $router instanceof RouterInterface);
        $senderEmailResolver = $container->get(id: SenderEmailResolver::class);
        \assert(assertion: $senderEmailResolver instanceof SenderEmailResolver);
        $tokenManager = $container->get(id: TokenManager::class);
        \assert(assertion: $tokenManager instanceof TokenManager);
        $container->set(
            id: MailerService::class,
            service: new MailerService(
                mailer: $mailer,
                templating: $twig,
                translator: $translator,
                siteParams: $siteParameterResolver,
                router: $router,
                senderEmailResolver: $senderEmailResolver,
                tokenManager: $tokenManager
            )
        );

        return $capture;
    }
}
