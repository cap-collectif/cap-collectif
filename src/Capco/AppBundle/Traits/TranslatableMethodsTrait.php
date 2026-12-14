<?php

declare(strict_types=1);

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Exception\TranslatableException;
use Capco\AppBundle\Model\TranslationInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

trait TranslatableMethodsTrait
{
    /**
     * @return Collection<string, TranslationInterface>
     */
    public function getTranslations(): Collection
    {
        // initialize collection, usually in ctor
        if (null === $this->translations) {
            $this->translations = new ArrayCollection();
        }

        return $this->translations;
    }

    /**
     * @param iterable<TranslationInterface> $translations
     *
     * @throws TranslatableException
     */
    public function setTranslations(iterable $translations): void
    {
        $this->ensureIsIterableOrCollection(translations: $translations);

        foreach ($translations as $translation) {
            $this->addTranslation(translation: $translation);
        }
    }

    /**
     * @return Collection<string, TranslationInterface>
     */
    public function getNewTranslations(): Collection
    {
        // initialize collection, usually in ctor
        if (null === $this->newTranslations) {
            $this->newTranslations = new ArrayCollection();
        }

        return $this->newTranslations;
    }

    public function addTranslation(TranslationInterface $translation): void
    {
        $this->getTranslations()
            ->set(key: $translation->getLocale(), value: $translation)
        ;
        $translation->setTranslatable(translatable: $this);
    }

    public function removeTranslation(TranslationInterface $translation): void
    {
        $this->getTranslations()
            ->removeElement(element: $translation)
        ;
    }

    /**
     * Returns translation for specific locale (creates new one if doesn't exists). If requested translation doesn't
     * exist, it will first try to fallback default locale If any translation doesn't exist, it will be added to
     * newTranslations collection. In order to persist new translations, call mergeNewTranslations method, before flush.
     *
     * @param null|string $locale The locale (en, ru, fr) | null If null, will try with current locale
     */
    public function translate(?string $locale = null, bool $fallbackToDefault = true): TranslationInterface
    {
        return $this->doTranslate(locale: $locale, fallbackToDefault: $fallbackToDefault);
    }

    /**
     * Merges newly created translations into persisted translations.
     */
    public function mergeNewTranslations(): void
    {
        foreach ($this->getNewTranslations() as $newTranslation) {
            if (!$newTranslation->isEmpty() && !$this->getTranslations()->contains(element: $newTranslation)) {
                $this->addTranslation(translation: $newTranslation);
                $this->getNewTranslations()
                    ->removeElement(element: $newTranslation)
                ;
            }
        }

        foreach ($this->getTranslations() as $translation) {
            if (!$translation->isEmpty()) {
                continue;
            }

            $this->removeTranslation(translation: $translation);
        }
    }

    public function setCurrentLocale(string $locale): void
    {
        $this->currentLocale = $locale;
    }

    public function getCurrentLocale(): string
    {
        return $this->currentLocale ?: $this->getDefaultLocale();
    }

    public function setDefaultLocale(string $locale): void
    {
        $this->defaultLocale = $locale;
    }

    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public static function getTranslationEntityClass(): string
    {
        return static::class . 'Translation';
    }

    public function getTranslationBySlug(string $slug): TranslationInterface
    {
        $translation = $this->getTranslations()->filter(
            p: fn (TranslationInterface $translation) => $translation->getSlug() === $slug
        )->first();

        if (false === $translation) {
            throw new \InvalidArgumentException(message: 'Translation not found with slug: ' . $slug);
        }

        return $translation;
    }

    /**
     * Returns translation for specific locale (creates new one if doesn't exists). If requested translation doesn't
     * exist, it will first try to fallback default locale If any translation doesn't exist, it will be added to
     * newTranslations collection. In order to persist new translations, call mergeNewTranslations method, before flush.
     *
     * @param null|string $locale The locale (en, ru, fr) | null If null, will try with current locale
     */
    protected function doTranslate(?string $locale = null, bool $fallbackToDefault = true): TranslationInterface
    {
        if (null === $locale) {
            $locale = $this->getCurrentLocale();
        }

        $foundTranslation = $this->findTranslationByLocale(locale: $locale);
        if ($foundTranslation && !$foundTranslation->isEmpty()) {
            return $foundTranslation;
        }

        if ($fallbackToDefault) {
            $fallbackTranslation = $this->resolveFallbackTranslation(locale: $locale);
            if (null !== $fallbackTranslation) {
                return $fallbackTranslation;
            }
        }

        if ($foundTranslation) {
            return $foundTranslation;
        }

        $translationEntityClass = static::getTranslationEntityClass();

        /** @var TranslationInterface $translation */
        $translation = new $translationEntityClass();
        $translation->setLocale(locale: $locale);

        $this->getNewTranslations()
            ->set(key: $translation->getLocale(), value: $translation)
        ;
        $translation->setTranslatable(translatable: $this);

        return $translation;
    }

    /**
     * An extra feature allows you to proxy translated fields of a translatable entity.
     *
     * @param array<int, mixed> $arguments
     *
     * @return mixed The translated value of the field for current locale
     */
    protected function proxyCurrentLocaleTranslation(string $method, array $arguments = [])
    {
        // allow $entity->name call $entity->getName() in templates
        if (!method_exists(object_or_class: self::getTranslationEntityClass(), method: $method)) {
            $method = 'get' . ucfirst(string: $method);
        }

        $translation = $this->translate(locale: $this->getCurrentLocale());

        return $translation->{$method}(...$arguments);
    }

    /**
     * Finds specific translation in collection by its locale.
     */
    private function findTranslationByLocale(string $locale, bool $withNewTranslations = true): ?TranslationInterface
    {
        $translation = $this->getTranslations()
            ->get(key: $locale)
        ;

        if ($translation) {
            return $translation;
        }

        if ($withNewTranslations) {
            return $this->getNewTranslations()
                ->get(key: $locale)
            ;
        }

        return null;
    }

    private function computeFallbackLocale(string $locale): ?string
    {
        if (false !== strrchr(haystack: $locale, needle: '_')) {
            return substr(string: $locale, offset: 0, length: -\strlen(string: strrchr(haystack: $locale, needle: '_')));
        }

        return null;
    }

    /**
     * @param Collection|mixed $translations
     *
     * @throws TranslatableException
     */
    private function ensureIsIterableOrCollection($translations): void
    {
        if ($translations instanceof Collection) {
            return;
        }

        if (is_iterable(value: $translations)) {
            return;
        }

        throw new TranslatableException(
            message: sprintf('$translations parameter must be iterable or %s', Collection::class)
        );
    }

    private function resolveFallbackTranslation(string $locale): ?TranslationInterface
    {
        $fallbackLocale = $this->computeFallbackLocale(locale: $locale);

        if (null !== $fallbackLocale) {
            $translation = $this->findTranslationByLocale(locale: $fallbackLocale);
            if ($translation && !$translation->isEmpty()) {
                return $translation;
            }
        }

        return $this->findTranslationByLocale(locale: $this->getDefaultLocale(), withNewTranslations: false);
    }
}
