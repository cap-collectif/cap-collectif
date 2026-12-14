<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Enum\TranslationLocale;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Twig\Environment;

class MultilangueRouteListener
{
    public function __construct(
        private readonly Manager $manager,
        private readonly LocaleRepository $localeRepository,
        private readonly Environment $templating
    ) {}

    public function onKernelRequest(RequestEvent $event)
    {
        if ($urlLocalisation = self::getUrlLocalisation(request: $event->getRequest())) {
            if (!$this->isFeatureActive()) {
                $this->render404(event: $event);
            }
            if (!$this->isLocalePublished(localeCode: $urlLocalisation)) {
                $this->render404(event: $event);
            }
        }
    }

    private function render404(RequestEvent $event): void
    {
        $event->setResponse(
            response: new Response(
                content: $this->templating->render(name: '@CapcoApp/Default/404.html.twig'),
                status: Response::HTTP_NOT_FOUND
            )
        );
    }

    private function isFeatureActive(): bool
    {
        return $this->manager->isActive(name: 'multilangue');
    }

    private function isLocalePublished(string $localeCode): bool
    {
        return $this->localeRepository->isCodePublished(userLocaleCode: $localeCode);
    }

    private static function getUrlLocalisation(Request $request): ?string
    {
        $urlPrefix = self::getUrlPrefix(request: $request);
        if (!\in_array(needle: $urlPrefix, haystack: TranslationLocale::getAvailablePrefixes())) {
            return null;
        }
        foreach (TranslationLocale::getAvailableTypes() as $code) {
            if (explode(separator: '-', string: (string) $code)[0] === $urlPrefix) {
                return $code;
            }
        }

        return null;
    }

    private static function getUrlPrefix(Request $request): string
    {
        $explodedUri = explode(separator: '/', string: $request->getRequestUri());
        if ('' === $explodedUri[0] && isset($explodedUri[1])) {
            return $explodedUri[1];
        }

        return $explodedUri[0];
    }
}
