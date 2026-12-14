<?php

namespace Capco\AppBundle\GraphQL\Mutation\Page;

use Capco\AppBundle\Entity\Page;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CreatePageMutation implements MutationInterface
{
    use MutationTrait;
    use PageInputTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MediaRepository $mediaRepository,
        private readonly LocaleRepository $localeRepository
    ) {}

    /**
     * @return array{page: null|Page, errorCode: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $translations = $input->offsetGet(offset: 'translations') ?? [];
        $errorCode = $this->getTranslationsErrorCode(translations: $translations, defaultLocale: $this->localeRepository->getDefaultCode());
        if (null !== $errorCode) {
            return ['page' => null, 'errorCode' => $errorCode];
        }

        $page = new Page();
        $this->applyTranslations(page: $page, translations: $translations);
        $page->setIsEnabled(isEnabled: (bool) ($input->offsetGet(offset: 'isEnabled') ?? true));
        $this->applyCoverAndCustomCode(page: $page, input: $input, mediaRepository: $this->mediaRepository);

        $this->em->persist($page);
        $this->em->flush();

        return ['page' => $page, 'errorCode' => null];
    }
}
