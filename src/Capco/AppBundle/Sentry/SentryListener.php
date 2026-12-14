<?php

namespace Capco\AppBundle\Sentry;

use Capco\AppBundle\Utils\RequestGuesser;
use Capco\UserBundle\Entity\User;
use Psr\Log\LoggerInterface;
use Sentry\State\HubInterface;
use Sentry\State\Scope;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleErrorEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Security;

class SentryListener implements EventSubscriberInterface
{
    public function __construct(
        private readonly HubInterface $hub,
        private readonly Security $security,
        private readonly LoggerInterface $logger
    ) {}

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMasterRequest()) {
            return;
        }

        $request = $event->getRequest();
        $userData['ip_address'] = RequestGuesser::getClientIpFromRequest(request: $request);

        if ($user = $this->security->getUser()) {
            $userData['username'] = $user instanceof User ? $user->getUsername() : $user->getUserIdentifier();
            if ($user instanceof User) {
                $userData['email'] = $user->getEmail();
            }
            $userData['roles'] = json_encode(value: $user->getRoles());
        } else {
            $userData['username'] = 'anon.';
        }

        $this->hub->configureScope(callback: static function (Scope $scope) use ($userData, $request): void {
            $scope->setUser(user: $userData);
            $scope->setTag(key: 'request_locale', value: $request->getLocale());
        });
    }

    public function onKernelController(ControllerEvent $event): void
    {
        if (!$event->isMasterRequest()) {
            return;
        }

        if (!$event->getRequest()->attributes->has(key: '_route')) {
            return;
        }

        $request = $event->getRequest();
        $matchedRoute = (string) $request->attributes->get(key: '_route');
        $refererUrl = filter_var(value: $request->headers->get(key: 'referer'), filter: \FILTER_SANITIZE_URL);

        $this->hub->configureScope(callback: static function (Scope $scope) use (
            $matchedRoute,
            $refererUrl
        ): void {
            $scope->setTag(key: 'route', value: $matchedRoute);
            $scope->setTag(key: 'referer', value: $refererUrl);
        });
    }

    public function onKernelTerminate(TerminateEvent $event): void
    {
        $statusCode = $event->getResponse()->getStatusCode();

        $this->hub->configureScope(callback: static function (Scope $scope) use ($statusCode): void {
            $scope->setTag(key: 'status_code', value: (string) $statusCode);
        });

        if ($statusCode >= 500) {
            // 5XX response are private/security data safe so let's log them for debugging purpose
            $this->logger->error(message: '500 returned', context: ['response' => $event->getResponse()]);
        }
    }

    public function onConsoleCommand(ConsoleCommandEvent $event): void
    {
        $command = $event->getCommand();
        $this->hub->configureScope(callback: static function (Scope $scope) use ($command): void {
            $scope->setTag(key: 'command', value: $command ? $command->getName() : 'N/A');
        });
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $this->hub->captureException(exception: $event->getThrowable());
    }

    public function onConsoleError(ConsoleErrorEvent $event): void
    {
        $this->hub->captureException(exception: $event->getError());

        $command = $event->getCommand();
        $this->hub->configureScope(callback: static function (Scope $scope) use ($command): void {
            $scope->setTag(key: 'command', value: $command ? $command->getName() : 'N/A');
        });
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 1],
            KernelEvents::CONTROLLER => ['onKernelController', 10000],
            KernelEvents::TERMINATE => ['onKernelTerminate', 1],
            ConsoleEvents::COMMAND => ['onConsoleCommand', 1],
            KernelEvents::EXCEPTION => ['onKernelException', 1],
            ConsoleEvents::ERROR => ['onConsoleError', 1],
        ];
    }
}
