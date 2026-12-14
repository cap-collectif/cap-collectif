<?php

declare(strict_types=1);

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Model\TranslatableInterface;
use Capco\AppBundle\Model\TranslationInterface;
use Capco\AppBundle\Provider\LocaleProviderInterface;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Event\LifecycleEventArgs;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\ClassMetadataInfo;
use Doctrine\Persistence\ObjectManager;

final class TranslatableEventSubscriber implements EventSubscriberInterface
{
    /**
     * @var string
     */
    public const LOCALE = 'locale';

    private readonly int $translatableFetchMode;

    private readonly int $translationFetchMode;

    public function __construct(
        private readonly LocaleProviderInterface $localeProvider,
        string $translatableFetchMode,
        string $translationFetchMode
    ) {
        $this->translatableFetchMode = $this->convertFetchString(fetchMode: $translatableFetchMode);
        $this->translationFetchMode = $this->convertFetchString(fetchMode: $translationFetchMode);
    }

    /**
     * Adds mapping to the translatable and translations.
     */
    public function loadClassMetadata(LoadClassMetadataEventArgs $loadClassMetadataEventArgs): void
    {
        $classMetadata = $loadClassMetadataEventArgs->getClassMetadata();
        if (!$classMetadata->reflClass instanceof \ReflectionClass) {
            // Class has not yet been fully built, ignore this event
            return;
        }

        if ($classMetadata->isMappedSuperclass) {
            return;
        }

        if (is_a(object_or_class: $classMetadata->reflClass->getName(), class: TranslatableInterface::class, allow_string: true)) {
            $this->mapTranslatable(classMetadataInfo: $classMetadata);
        }

        if (is_a(object_or_class: $classMetadata->reflClass->getName(), class: TranslationInterface::class, allow_string: true)) {
            $this->mapTranslation(classMetadataInfo: $classMetadata, objectManager: $loadClassMetadataEventArgs->getObjectManager());
        }
    }

    public function postLoad(LifecycleEventArgs $lifecycleEventArgs): void
    {
        $this->setLocales(lifecycleEventArgs: $lifecycleEventArgs);
    }

    public function prePersist(LifecycleEventArgs $lifecycleEventArgs): void
    {
        $this->setLocales(lifecycleEventArgs: $lifecycleEventArgs);
    }

    /**
     * @return string[]
     */
    public function getSubscribedEvents(): array
    {
        return [Events::loadClassMetadata, Events::postLoad, Events::prePersist];
    }

    /**
     * Convert string FETCH mode to required string.
     */
    private function convertFetchString(int|string $fetchMode): int
    {
        if (\is_int(value: $fetchMode)) {
            return $fetchMode;
        }

        if ('EAGER' === $fetchMode) {
            return ClassMetadataInfo::FETCH_EAGER;
        }

        if ('EXTRA_LAZY' === $fetchMode) {
            return ClassMetadataInfo::FETCH_EXTRA_LAZY;
        }

        return ClassMetadataInfo::FETCH_LAZY;
    }

    private function mapTranslatable(ClassMetadataInfo $classMetadataInfo): void
    {
        if ($classMetadataInfo->hasAssociation(fieldName: 'translations')) {
            return;
        }

        $classMetadataInfo->mapOneToMany(mapping: [
            'fieldName' => 'translations',
            'mappedBy' => 'translatable',
            'indexBy' => self::LOCALE,
            'cascade' => ['persist', 'merge', 'remove'],
            'fetch' => $this->translatableFetchMode,
            'targetEntity' => $classMetadataInfo->getReflectionClass()
                ->getMethod(name: 'getTranslationEntityClass')
                ->invoke(object: null),
            'orphanRemoval' => true,
        ]);
    }

    private function mapTranslation(ClassMetadataInfo $classMetadataInfo, ObjectManager $objectManager): void
    {
        if (!$classMetadataInfo->hasAssociation(fieldName: 'translatable')) {
            $targetEntity = $classMetadataInfo->getReflectionClass()
                ->getMethod(name: 'getTranslatableEntityClass')
                ->invoke(object: null)
            ;

            /** @var ClassMetadataInfo $classMetadata */
            $classMetadata = $objectManager->getClassMetadata(className: $targetEntity);

            $singleIdentifierFieldName = $classMetadata->getSingleIdentifierFieldName();

            $classMetadataInfo->mapManyToOne(mapping: [
                'fieldName' => 'translatable',
                'inversedBy' => 'translations',
                'cascade' => ['persist', 'merge'],
                'fetch' => $this->translationFetchMode,
                'joinColumns' => [[
                    'name' => 'translatable_id',
                    'referencedColumnName' => $singleIdentifierFieldName,
                    'onDelete' => 'CASCADE',
                ]],
                'targetEntity' => $targetEntity,
            ]);
        }

        $name = $classMetadataInfo->getTableName() . '_unique_translation';
        if (!$this->hasUniqueTranslationConstraint(classMetadataInfo: $classMetadataInfo, name: $name)
            && $classMetadataInfo->getName() === $classMetadataInfo->rootEntityName) {
            $classMetadataInfo->table['uniqueConstraints'][$name] = [
                'columns' => ['translatable_id', self::LOCALE],
            ];
        }

        if (!$classMetadataInfo->hasField(fieldName: self::LOCALE) && !$classMetadataInfo->hasAssociation(fieldName: self::LOCALE)) {
            $classMetadataInfo->mapField(mapping: [
                'fieldName' => self::LOCALE,
                'type' => 'string',
            ]);
        }
    }

    private function setLocales(LifecycleEventArgs $lifecycleEventArgs): void
    {
        $entity = $lifecycleEventArgs->getEntity();
        if (!$entity instanceof TranslatableInterface) {
            return;
        }

        $currentLocale = $this->localeProvider->provideCurrentLocale();
        if ($currentLocale) {
            $entity->setCurrentLocale(locale: $currentLocale);
        }

        $fallbackLocale = $this->localeProvider->provideFallbackLocale();
        if ($fallbackLocale) {
            $entity->setDefaultLocale(locale: $fallbackLocale);
        }
    }

    private function hasUniqueTranslationConstraint(ClassMetadataInfo $classMetadataInfo, string $name): bool
    {
        return isset($classMetadataInfo->table['uniqueConstraints'][$name]);
    }
}
