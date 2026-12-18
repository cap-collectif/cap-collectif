<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\Locale\DefaultLocaleCodeDataloader;
use Capco\AppBundle\Locale\PublishedLocalesDataloader;
use Capco\AppBundle\Toggle\Manager;
use Negotiation\LanguageNegotiator;
use Symfony\Component\HttpFoundation\Request;
use Twig\Extension\RuntimeExtensionInterface;

class BrowserLanguageRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        protected Manager $toggleManager,
        protected PublishedLocalesDataloader $localeDataloader,
        protected DefaultLocaleCodeDataloader $defaultLocaleCodeDataloader
    ) {}

    public function getBrowserLanguage(Request $request, $viewer = null): string
    {
        if ($this->toggleManager->isActive(name: Manager::multilangue)) {
            $availableLocales = [];

            foreach ($this->localeDataloader->__invoke(viewer: $viewer) as $key => $locale) {
                $availableLocales[$key] = $locale->getCode();
            }

            if ($request->cookies && $request->cookies->has(key: 'locale')) {
                $chosenLocale = $request->cookies->get(key: 'locale');
                if (\in_array(needle: $chosenLocale, haystack: $availableLocales, strict: true)) {
                    return $chosenLocale;
                }
            }
            $chosenLocale = $this->defaultLocaleCodeDataloader->__invoke();

            $acceptLanguages = trim(string: $request->headers->get(key: 'Accept-Language') ?? '');
            if ('' !== $acceptLanguages) {
                $negotiator = new LanguageNegotiator();
                $bestLanguage = $negotiator->getBest(header: $acceptLanguages, priorities: $availableLocales);

                if (null !== $bestLanguage) {
                    $chosenLocale = $bestLanguage->getValue();
                }
            }

            return $chosenLocale;
        }

        return $this->defaultLocaleCodeDataloader->__invoke();
    }
}
