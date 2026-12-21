<?php

namespace Capco\AppBundle\GraphQL\Mutation\Theme;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\ThemeErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;

trait ThemeInputTrait
{
    /**
     * Column lengths of theme_translation, exceeding them would fail at flush time.
     *
     * @var array<string, int>
     */
    private static array $maxLengths = ['title' => 255, 'teaser' => 255, 'metaDescription' => 160];

    /**
     * @param iterable<array{locale?: string, title?: string, teaser?: ?string, body?: ?string, metaDescription?: ?string}> $translations
     *
     * @return null|string the error code, if any
     */
    private function validateTranslations(iterable $translations, string $defaultLocale): ?string
    {
        $hasDefaultLocaleTranslation = false;
        foreach ($translations as $translation) {
            $isDefaultLocale = ($translation['locale'] ?? null) === $defaultLocale;
            // A blank translation outside the default locale asks for that locale to be removed.
            if (!$isDefaultLocale && self::isBlankTranslation(translation: $translation)) {
                continue;
            }
            if ('' === trim(string: (string) ($translation['title'] ?? ''))) {
                return ThemeErrorCode::TITLE_REQUIRED;
            }
            foreach (self::$maxLengths as $field => $maxLength) {
                if (mb_strlen(string: trim(string: (string) ($translation[$field] ?? ''))) > $maxLength) {
                    return ThemeErrorCode::VALUE_TOO_LONG;
                }
            }
            if ($isDefaultLocale) {
                $hasDefaultLocaleTranslation = true;
            }
        }

        return $hasDefaultLocaleTranslation ? null : ThemeErrorCode::TITLE_REQUIRED;
    }

    /**
     * @param iterable<array{locale?: string, title?: string, teaser?: ?string, body?: ?string, metaDescription?: ?string}> $translations
     */
    private function applyTranslations(Theme $theme, iterable $translations): void
    {
        foreach ($translations as $translationInput) {
            $locale = (string) $translationInput['locale'];
            // Validation only lets a blank translation through outside the default locale.
            if (self::isBlankTranslation(translation: $translationInput)) {
                $existingTranslation = $theme->getTranslations()->get(key: $locale);
                if ($existingTranslation) {
                    $theme->removeTranslation(translation: $existingTranslation);
                }

                continue;
            }
            $translation = $theme->translate(locale: $locale, fallbackToDefault: false);
            $translation->setTitle(trim(string: (string) $translationInput['title']));
            $translation->setTeaser(self::nullIfBlank(value: $translationInput['teaser'] ?? null));
            $translation->setBody(self::nullIfBlank(value: $translationInput['body'] ?? null));
            $translation->setMetaDescription(self::nullIfBlank(value: $translationInput['metaDescription'] ?? null));
        }
        $theme->mergeNewTranslations();
    }

    private function applyFields(Theme $theme, Argument $input): void
    {
        $theme->setIsEnabled(isEnabled: (bool) ($input->offsetGet(offset: 'isEnabled') ?? $theme->getIsEnabled() ?? true));
        $theme->setPosition(position: (int) ($input->offsetGet(offset: 'position') ?? $theme->getPosition() ?? 0));
        // A null status means "no status", so only an absent field keeps the current one.
        if ($input->offsetExists(offset: 'status')) {
            $theme->setStatus(status: $input->offsetGet(offset: 'status'));
        }
        if ($input->offsetExists(offset: 'customCode')) {
            $theme->setCustomCode(customCode: self::nullIfBlank(value: $input->offsetGet(offset: 'customCode')));
        }
    }

    // Media ids are exposed raw (no Relay global id) while user ids are global ids, so both forms
    // are decoded here rather than going through GlobalIdResolver::resolve(), which cannot look up
    // a raw media id and would silently drop it.
    private function applyAuthorAndMedia(
        Theme $theme,
        Argument $input,
        UserRepository $userRepository,
        MediaRepository $mediaRepository
    ): void {
        if ($input->offsetExists(offset: 'author')) {
            $authorId = $input->offsetGet(offset: 'author');
            $author = $authorId ? $userRepository->find(id: GlobalIdResolver::getDecodedId(uuidOrGlobalId: (string) $authorId, returnId: true)) : null;
            if ($authorId && !$author instanceof User) {
                throw new UserError(message: sprintf('Unknown author with id: %s', $authorId));
            }
            $theme->setAuthor(author: $author);
        }

        if ($input->offsetExists(offset: 'media')) {
            $mediaId = $input->offsetGet(offset: 'media');
            $media = $mediaId ? $mediaRepository->find(id: GlobalIdResolver::getDecodedId(uuidOrGlobalId: (string) $mediaId, returnId: true)) : null;
            if ($mediaId && !$media instanceof Media) {
                throw new UserError(message: sprintf('Unknown media with id: %s', $mediaId));
            }
            $theme->setMedia(media: $media);
        }
    }

    /**
     * @param array{locale?: string, title?: string, teaser?: ?string, body?: ?string, metaDescription?: ?string} $translation
     */
    private static function isBlankTranslation(array $translation): bool
    {
        foreach (['title', 'teaser', 'body', 'metaDescription'] as $field) {
            if ('' !== trim(string: (string) ($translation[$field] ?? ''))) {
                return false;
            }
        }

        return true;
    }

    // Values are stored trimmed, like the title, so that the length validated is the length stored.
    private static function nullIfBlank(?string $value): ?string
    {
        $value = null === $value ? '' : trim(string: $value);

        return '' === $value ? null : $value;
    }
}
