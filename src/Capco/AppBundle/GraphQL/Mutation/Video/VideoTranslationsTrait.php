<?php

namespace Capco\AppBundle\GraphQL\Mutation\Video;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Video;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;

trait VideoTranslationsTrait
{
    /**
     * @param iterable<array{title?: string, body?: ?string, locale?: string}> $translations
     */
    private function hasValidTranslations(iterable $translations, string $defaultLocale): bool
    {
        $hasDefaultLocaleTranslation = false;
        foreach ($translations as $translation) {
            if ('' === trim(string: (string) ($translation['title'] ?? ''))) {
                return false;
            }
            if (($translation['locale'] ?? null) === $defaultLocale) {
                $hasDefaultLocaleTranslation = true;
            }
        }

        return $hasDefaultLocaleTranslation;
    }

    /**
     * @param iterable<array{title?: string, body?: ?string, locale?: string}> $translations
     */
    private function applyTranslations(Video $video, iterable $translations): void
    {
        foreach ($translations as $translationInput) {
            $translation = $video->translate(locale: (string) $translationInput['locale'], fallbackToDefault: false);
            $translation->setTitle(trim(string: (string) $translationInput['title']));
            // The "body" column is NOT NULL with no default, so an empty description must be stored as ''.
            $translation->setBody($translationInput['body'] ?? '');
        }
        $video->mergeNewTranslations();
    }

    // Media ids are exposed raw (no Relay global id) while user ids are global ids, so both forms
    // are decoded here rather than going through GlobalIdResolver::resolve(), which cannot look up
    // a raw media id and would silently drop it.
    private function applyAuthorAndMedia(
        Video $video,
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
            $video->setAuthor(author: $author);
        }

        if ($input->offsetExists(offset: 'media')) {
            $mediaId = $input->offsetGet(offset: 'media');
            $media = $mediaId ? $mediaRepository->find(id: GlobalIdResolver::getDecodedId(uuidOrGlobalId: (string) $mediaId, returnId: true)) : null;
            if ($mediaId && !$media instanceof Media) {
                throw new UserError(message: sprintf('Unknown media with id: %s', $mediaId));
            }
            $video->setMedia(media: $media);
        }
    }
}
