<?php

namespace Capco\AppBundle\Translator;

use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class NoTranslator implements TranslatorInterface, TranslatorBagInterface, LocaleAwareInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {}

    public function trans($id, array $parameters = [], $domain = null, $locale = null)
    {
        if ('routes' === $domain) {
            return $this->translator->trans(id: $id, parameters: $parameters, domain: $domain, locale: $locale);
        }
        if (0 === \count(value: $parameters)) {
            return $id;
        }

        return $id . ' ' . json_encode(value: $parameters);
    }

    public function transChoice(
        $id,
        $number,
        array $parameters = [],
        $domain = null,
        $locale = null
    ) {
        return $this->trans(id: $id, parameters: $parameters, domain: $domain, locale: $locale);
    }

    public function getCatalogue($locale = null)
    {
        if (!$this->translator instanceof TranslatorBagInterface) {
            throw new \RuntimeException(message: "Translator doesn't implement TranslatorBagInterface.");
        }

        return $this->translator->getCatalogue(locale: $locale);
    }

    public function setLocale($locale)
    {
        return $this->translator->setLocale($locale);
    }

    public function getLocale()
    {
        return $this->translator->getLocale();
    }
}
