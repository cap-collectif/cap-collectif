<?php

namespace Capco\AppBundle\GraphQL\Mutation\Theme;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\ThemeErrorCode;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UpdateThemeMutation implements MutationInterface
{
    use MutationTrait;
    use ThemeInputTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ThemeRepository $themeRepository,
        private readonly UserRepository $userRepository,
        private readonly MediaRepository $mediaRepository,
        private readonly LocaleRepository $localeRepository,
        private readonly Indexer $indexer
    ) {}

    /**
     * @return array{theme?: null|Theme, errorCode?: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $theme = $this->themeRepository->find(id: $input->offsetGet(offset: 'id'));
        if (!$theme instanceof Theme) {
            return ['theme' => null, 'errorCode' => ThemeErrorCode::NOT_FOUND];
        }

        $translations = $input->offsetGet(offset: 'translations') ?? [];
        $errorCode = $this->validateTranslations(translations: $translations, defaultLocale: $this->localeRepository->getDefaultCode());
        if ($errorCode) {
            return ['theme' => null, 'errorCode' => $errorCode];
        }

        $this->applyTranslations(theme: $theme, translations: $translations);
        $this->applyFields(theme: $theme, input: $input);
        $this->applyAuthorAndMedia(theme: $theme, input: $input, userRepository: $this->userRepository, mediaRepository: $this->mediaRepository);
        // Gedmo only watches a few Theme columns, while most edits change other fields or the translations.
        $theme->setUpdatedAt(updatedAt: new \DateTime());

        $this->em->flush();

        // Translations are not indexable, so changing only them would not trigger ElasticsearchDoctrineListener.
        $this->indexer->index(entityFQN: Theme::class, identifier: $theme->getId());
        $this->indexer->finishBulk();

        return ['theme' => $theme, 'errorCode' => null];
    }
}
