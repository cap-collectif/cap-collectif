<?php

namespace Capco\AppBundle\GraphQL\Mutation\Page;

use Capco\AppBundle\Entity\Page;
use Capco\AppBundle\Enum\PageErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\PageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UpdatePageMutation implements MutationInterface
{
    use MutationTrait;
    use PageInputTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PageRepository $pageRepository,
        private readonly MediaRepository $mediaRepository,
        private readonly LocaleRepository $localeRepository
    ) {}

    /**
     * @return array{page: null|Page, errorCode: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $page = $this->pageRepository->find(id: GlobalIdResolver::getDecodedId(uuidOrGlobalId: (string) $input->offsetGet(offset: 'id'), returnId: true));
        if (!$page instanceof Page) {
            return ['page' => null, 'errorCode' => PageErrorCode::NOT_FOUND];
        }

        $translations = $input->offsetGet(offset: 'translations') ?? [];
        $errorCode = $this->getTranslationsErrorCode(translations: $translations, defaultLocale: $this->localeRepository->getDefaultCode());
        if (null !== $errorCode) {
            return ['page' => null, 'errorCode' => $errorCode];
        }

        $this->applyTranslations(page: $page, translations: $translations);
        $this->removeTranslations(page: $page, deletedLocales: $input->offsetGet(offset: 'deletedTranslationLocales') ?? [], translations: $translations);
        $page->setIsEnabled(isEnabled: (bool) ($input->offsetGet(offset: 'isEnabled') ?? $page->getIsEnabled()));
        $this->applyCoverAndCustomCode(page: $page, input: $input, mediaRepository: $this->mediaRepository);
        // The "updatedAt" column has no Gedmo listener: only translation changes refreshed it so far.
        $page->setUpdatedAt(updatedAt: new \DateTime());

        $this->em->flush();

        return ['page' => $page, 'errorCode' => null];
    }

    /**
     * The default locale translation is required, and a locale sent in "translations" wins over its deletion.
     *
     * @param iterable<string>                 $deletedLocales
     * @param iterable<array{locale?: string}> $translations
     */
    private function removeTranslations(Page $page, iterable $deletedLocales, iterable $translations): void
    {
        $keptLocales = [$this->localeRepository->getDefaultCode()];
        foreach ($translations as $translation) {
            $keptLocales[] = $translation['locale'] ?? null;
        }

        foreach ($deletedLocales as $locale) {
            if (\in_array(needle: $locale, haystack: $keptLocales, strict: true)) {
                continue;
            }
            foreach ($page->getTranslations() as $translation) {
                // The "translations" association has orphanRemoval: removing it from the collection deletes the row.
                if ($translation->getLocale() === $locale) {
                    $page->removeTranslation(translation: $translation);
                }
            }
        }
    }
}
