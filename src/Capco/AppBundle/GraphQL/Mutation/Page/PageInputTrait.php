<?php

namespace Capco\AppBundle\GraphQL\Mutation\Page;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Page;
use Capco\AppBundle\Enum\PageErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\MediaRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;

trait PageInputTrait
{
    /**
     * Every translation needs a title, and the default locale also needs a content: the public page
     * is not rendered without both.
     *
     * @param iterable<array{locale?: string, title?: string, body?: ?string, metaDescription?: ?string}> $translations
     */
    private function getTranslationsErrorCode(iterable $translations, string $defaultLocale): ?string
    {
        $defaultLocaleTranslation = null;
        foreach ($translations as $translation) {
            if ('' === trim(string: (string) ($translation['title'] ?? ''))) {
                return PageErrorCode::TITLE_REQUIRED;
            }
            if (($translation['locale'] ?? null) === $defaultLocale) {
                $defaultLocaleTranslation = $translation;
            }
        }

        if (null === $defaultLocaleTranslation) {
            return PageErrorCode::TITLE_REQUIRED;
        }

        if (self::isBodyEmpty(body: $defaultLocaleTranslation['body'] ?? null)) {
            return PageErrorCode::BODY_REQUIRED;
        }

        return null;
    }

    /**
     * @param iterable<array{locale?: string, title?: string, body?: ?string, metaDescription?: ?string}> $translations
     */
    private function applyTranslations(Page $page, iterable $translations): void
    {
        foreach ($translations as $translationInput) {
            $translation = $page->translate(locale: (string) $translationInput['locale'], fallbackToDefault: false);
            $translation->setTitle(trim(string: (string) $translationInput['title']));
            // The "body" column is NOT NULL with no default, so an empty content must be stored as ''.
            $translation->setBody($translationInput['body'] ?? '');
            // Sonata stripped the tags of the meta description, which is rendered as plain text.
            $metaDescription = trim(string: strip_tags(string: (string) ($translationInput['metaDescription'] ?? '')));
            $translation->setMetaDescription('' === $metaDescription ? null : $metaDescription);
        }
        $page->mergeNewTranslations();
    }

    // Media ids are exposed raw (no Relay global id), so they are decoded here rather than going
    // through GlobalIdResolver::resolve(), which cannot look up a raw media id and would silently drop it.
    private function applyCoverAndCustomCode(Page $page, Argument $input, MediaRepository $mediaRepository): void
    {
        if ($input->offsetExists(offset: 'cover')) {
            $coverId = $input->offsetGet(offset: 'cover');
            $cover = $coverId ? $mediaRepository->find(id: GlobalIdResolver::getDecodedId(uuidOrGlobalId: (string) $coverId, returnId: true)) : null;
            if ($coverId && !$cover instanceof Media) {
                throw new UserError(message: sprintf('Unknown media with id: %s', $coverId));
            }
            $page->setCover(cover: $cover);
        }

        if ($input->offsetExists(offset: 'customCode')) {
            $customCode = $input->offsetGet(offset: 'customCode');
            $page->setCustomCode(customCode: null === $customCode || '' === trim(string: (string) $customCode) ? null : (string) $customCode);
        }
    }

    private static function isBodyEmpty(?string $body): bool
    {
        // Media-only contents are not empty even though they have no text.
        return '' === trim(string: html_entity_decode(string: strip_tags(string: (string) $body, allowed_tags: '<img><iframe><video><audio>')), characters: " \t\n\r\0\x0B\u{00A0}");
    }
}
