<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\Locale\PublishedLocalesDataloader;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\RuntimeExtensionInterface;

class LocaleLanguageRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        protected TranslatorInterface $translator,
        protected PublishedLocalesDataloader $localesDataloader,
        protected Manager $manager
    ) {}

    public function getLocaleMap($viewer = null): array
    {
        if (!$this->manager->isActive(name: Manager::multilangue)) {
            return [];
        }

        $publishedLocales = $this->localesDataloader->__invoke(viewer: $viewer);

        $mappedPublishedLocales = [];

        foreach ($publishedLocales as $key => $locale) {
            $mappedPublishedLocales[$key] = [
                'translationKey' => $this->translator->trans(
                    id: $locale->getTraductionKey(),
                    parameters: [],
                    domain: 'CapcoAppBundle',
                    locale: $locale->getCode()
                ),
                'code' => $locale->getCode(),
            ];
        }

        return $mappedPublishedLocales;
    }
}
