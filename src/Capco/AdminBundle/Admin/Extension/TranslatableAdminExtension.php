<?php

namespace Capco\AdminBundle\Admin\Extension;

use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\RequestParameter;
use Sonata\AdminBundle\Admin\AbstractAdminExtension;
use Sonata\AdminBundle\Admin\AdminInterface;

/**
 * @deprecated
 *
 * Extends SonataAdmin to add locale switcher on translatable entities.
 * You can remove it once sonata admin is no more used.
 */
class TranslatableAdminExtension extends AbstractAdminExtension
{
    /**
     * Locale of the content currently edited.
     */
    final public const TRANSLATABLE_LOCALE_PARAMETER = 'tl';
    protected ?string $translatableLocale = null;

    public function __construct(
        protected Manager $toggleManager,
        protected LocaleRepository $localeRepository
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function getEnabledTranslationLocales(): array
    {
        $locales = $this->toggleManager->isActive(name: 'multilangue')
            ? $this->localeRepository->findBy(criteria: ['enabled' => true, 'published' => true])
            : [$this->localeRepository->findDefaultLocale()];

        $localesAsArray = [];
        foreach ($locales as $locale) {
            $localesAsArray[] = [
                'id' => $locale->getId(),
                'code' => $locale->getCode(),
                'traductionKey' => $locale->getTraductionKey(),
            ];
        }

        return $localesAsArray;
    }

    public function alterNewInstance(AdminInterface $admin, object $object): void
    {
        $this->setLocale(admin: $admin, object: $object);
    }

    public function alterObject(AdminInterface $admin, object $object): void
    {
        $this->setLocale(admin: $admin, object: $object);
    }

    public function preUpdate(AdminInterface $admin, object $object): void
    {
        self::mergeNewTranslations(object: $object);
    }

    public function prePersist(AdminInterface $admin, object $object): void
    {
        self::mergeNewTranslations(object: $object);
    }

    public function getTranslatableLocale(AdminInterface $admin): string
    {
        $this->translatableLocale ??= $this->getLocaleFromRequest(admin: $admin) ?? $this->getDefaultTranslationLocale(admin: $admin);

        return $this->translatableLocale;
    }

    /**
     * @return array<string, string>
     */
    public function getPersistentParameters(AdminInterface $admin): array
    {
        return [self::TRANSLATABLE_LOCALE_PARAMETER => $this->getTranslatableLocale(admin: $admin)];
    }

    private function getDefaultTranslationLocale(AdminInterface $admin): string
    {
        if ($admin->hasRequest() && $admin->getRequest()->getLocale()) {
            return $admin->getRequest()->getLocale();
        }

        return $this->localeRepository->getDefaultCode();
    }

    private function getLocaleFromRequest(AdminInterface $admin): ?string
    {
        return $admin->hasRequest()
            ? RequestParameter::get(request: $admin->getRequest(), key: self::TRANSLATABLE_LOCALE_PARAMETER)
            : null;
    }

    private function setLocale(AdminInterface $admin, $object): void
    {
        $locale = $this->getTranslatableLocale(admin: $admin);

        if (method_exists(object_or_class: $object, method: 'setLocale')) {
            $object->setLocale($locale);
        } elseif (method_exists(object_or_class: $object, method: 'setCurrentLocale')) {
            $object->setCurrentLocale($locale);
        } elseif (method_exists(object_or_class: $object, method: 'setTranslatableLocale')) {
            $object->setTranslatableLocale($locale);
        }
    }

    private static function mergeNewTranslations($object): void
    {
        self::checkMethodMergeNewTranslation(object: $object);

        $object->mergeNewTranslations();
    }

    private static function checkMethodMergeNewTranslation($object): void
    {
        if (!method_exists(object_or_class: $object, method: 'mergeNewTranslations')) {
            throw new \InvalidArgumentException(message: sprintf('The object passed to "%s()" method MUST be properly configured using "knplabs/doctrine-behaviors" in order to have a "mergeNewTranslations" method.', __METHOD__));
        }
    }
}
