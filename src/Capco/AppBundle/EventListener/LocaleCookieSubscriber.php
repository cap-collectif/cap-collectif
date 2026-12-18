<?php

declare(strict_types=1);

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class LocaleCookieSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Manager $toggleManager,
        private readonly LocaleRepository $localeRepository
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (!$this->toggleManager->isActive(name: Manager::multilangue)) {
            return;
        }

        $request = $event->getRequest();
        // Media requests can resolve a different locale from the page that loads them.
        if (str_starts_with(haystack: $request->getPathInfo(), needle: '/media/')) {
            return;
        }

        $resolvedLocale = $this->localeRepository->getValidCode(userLocaleCode: $request->getLocale() ?: null);

        if ('' === $resolvedLocale) {
            return;
        }

        $currentLocaleCookie = $request->cookies->get(key: 'locale');
        if ($currentLocaleCookie === $resolvedLocale) {
            return;
        }

        $event->getResponse()->headers->setCookie(
            cookie: Cookie::create(
                name: 'locale',
                value: $resolvedLocale,
                expire: new \DateTimeImmutable(datetime: '+13 months'),
                path: '/',
                secure: $request->isSecure(),
                httpOnly: false,
                sameSite: Cookie::SAMESITE_STRICT
            )
        );
    }
}
