<?php

namespace Capco\AppBundle\GraphQL\Mutation\HomePageSection;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\Section\SectionTranslation;
use Capco\AppBundle\Enum\HomePageSectionErrorCode;

/**
 * Translations of the home page sections: the title, plus the subtitle (teaser) and the content (body) when the
 * section type displays them (Section::$fieldsForType).
 */
trait HomePageSectionInputTrait
{
    // Length of the section_translation.title column, exceeding it would fail at flush time
    private static int $titleMaxLength = 100;

    /**
     * @param iterable<array{locale?: string, title?: string, teaser?: ?string, body?: ?string}> $translations
     *
     * @return null|string the error code, if any
     */
    private static function validateTranslations(
        iterable $translations,
        string $sectionType,
        string $defaultLocale,
        ?string $existingDefaultTitle = null
    ): ?string {
        $hasDefaultLocaleTranslation = '' !== trim(string: $existingDefaultTitle ?? '');
        foreach ($translations as $translation) {
            $isDefaultLocale = ($translation['locale'] ?? null) === $defaultLocale;
            // A blank translation outside the default locale asks for that locale to be removed.
            if (!$isDefaultLocale && self::isBlankTranslation(translation: $translation, sectionType: $sectionType)) {
                continue;
            }
            $title = trim(string: (string) ($translation['title'] ?? ''));
            if ('' === $title) {
                return HomePageSectionErrorCode::TITLE_REQUIRED;
            }
            if (mb_strlen(string: $title) > self::$titleMaxLength) {
                return HomePageSectionErrorCode::VALUE_TOO_LONG;
            }
            if ($isDefaultLocale) {
                $hasDefaultLocaleTranslation = true;
            }
        }

        return $hasDefaultLocaleTranslation ? null : HomePageSectionErrorCode::TITLE_REQUIRED;
    }

    /**
     * @param iterable<array{locale?: string, title?: string, teaser?: ?string, body?: ?string}> $translations
     */
    private static function applyTranslations(Section $section, iterable $translations): void
    {
        $fields = self::getFieldsForType(sectionType: (string) $section->getType());
        foreach ($translations as $translationInput) {
            $locale = (string) $translationInput['locale'];
            // Validation only lets a blank translation through outside the default locale.
            if (self::isBlankTranslation(translation: $translationInput, sectionType: (string) $section->getType())) {
                $existingTranslation = self::findTranslation(section: $section, locale: $locale);
                if ($existingTranslation) {
                    $section->removeTranslation(translation: $existingTranslation);
                }

                continue;
            }

            /** @var SectionTranslation $translation */
            $translation = $section->translate(locale: $locale, fallbackToDefault: false);
            $translation->setTitle(title: trim(string: (string) $translationInput['title']));
            // Fields that the section type does not display are left untouched.
            if ($fields['teaser']) {
                $translation->setTeaser(teaser: self::nullIfBlank(value: $translationInput['teaser'] ?? null));
            }
            if ($fields['body']) {
                $translation->setBody(body: self::nullIfBlank(value: $translationInput['body'] ?? null));
            }
        }
        $section->mergeNewTranslations();
    }

    /**
     * @return array{title: bool, teaser: bool, body: bool, nbObjects: bool}
     */
    private static function getFieldsForType(string $sectionType): array
    {
        return Section::$fieldsForType[$sectionType] ?? ['title' => true, 'teaser' => false, 'body' => false, 'nbObjects' => false];
    }

    private static function findTranslation(Section $section, string $locale): ?SectionTranslation
    {
        foreach ($section->getTranslations() as $translation) {
            if ($translation instanceof SectionTranslation && $translation->getLocale() === $locale) {
                return $translation;
            }
        }

        return null;
    }

    /**
     * @param array{locale?: string, title?: string, teaser?: ?string, body?: ?string} $translation
     */
    private static function isBlankTranslation(array $translation, string $sectionType): bool
    {
        $fields = self::getFieldsForType(sectionType: $sectionType);
        foreach (['title', 'teaser', 'body'] as $field) {
            if ('title' !== $field && !$fields[$field]) {
                continue;
            }
            if ('' !== trim(string: (string) ($translation[$field] ?? ''))) {
                return false;
            }
        }

        return true;
    }

    private static function nullIfBlank(?string $value): ?string
    {
        $value = null === $value ? '' : trim(string: $value);

        return '' === $value ? null : $value;
    }
}
