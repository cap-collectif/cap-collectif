<?php

namespace Capco\AppBundle\GraphQL\Mutation\Theme;

use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CreateThemeMutation implements MutationInterface
{
    use MutationTrait;
    use ThemeInputTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $userRepository,
        private readonly MediaRepository $mediaRepository,
        private readonly LocaleRepository $localeRepository
    ) {}

    /**
     * @return array{theme?: null|Theme, errorCode?: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $translations = $input->offsetGet(offset: 'translations') ?? [];
        $errorCode = $this->validateTranslations(translations: $translations, defaultLocale: $this->localeRepository->getDefaultCode());
        if ($errorCode) {
            return ['theme' => null, 'errorCode' => $errorCode];
        }

        $theme = new Theme();
        $this->applyTranslations(theme: $theme, translations: $translations);
        $this->applyFields(theme: $theme, input: $input);
        $this->applyAuthorAndMedia(theme: $theme, input: $input, userRepository: $this->userRepository, mediaRepository: $this->mediaRepository);

        $this->em->persist($theme);
        $this->em->flush();

        return ['theme' => $theme, 'errorCode' => null];
    }
}
