<?php

namespace Capco\AppBundle\GraphQL\Resolver\GlobalSettings;

use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class GlobalSettingsQueryResolver implements QueryInterface
{
    final public const CATEGORY = 'settings.global';
    // Edited, with a version history, on the custom code page (CustomCodeVersioningService)
    final public const EXCLUDED_KEYNAMES = ['global.site.embed_js'];

    public function __construct(
        private readonly SiteParameterRepository $repository,
        private readonly EntityManagerInterface $entityManager
    ) {}

    /**
     * @return array<int, SiteParameter>
     */
    public function __invoke(): array
    {
        $parameters = array_values(
            array: array_filter(
                array: $this->repository->findBy(criteria: ['category' => self::CATEGORY], orderBy: ['position' => 'ASC']),
                callback: static fn (SiteParameter $parameter) => !\in_array(needle: $parameter->getKeyname(), haystack: self::EXCLUDED_KEYNAMES, strict: true)
            )
        );
        $translationRepository = $this->entityManager->getRepository(SiteParameterTranslation::class);

        foreach ($parameters as $parameter) {
            if (!$parameter->isTranslatable()) {
                continue;
            }

            // Complete the (possibly partial) translations collection with every stored translation.
            foreach ($translationRepository->findBy(criteria: ['translatable' => $parameter]) as $translation) {
                $parameter->addTranslation(translation: $translation);
            }
        }

        return $parameters;
    }
}
