<?php

namespace Capco\AppBundle\GraphQL\Resolver\PrivacySettings;

use Capco\AppBundle\Entity\SiteParameterTranslation;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class PrivacySettingsQueryResolver implements QueryInterface
{
    public function __construct(
        private readonly SiteParameterRepository $repository,
        private readonly EntityManagerInterface $entityManager
    ) {}

    /**
     * @return array<int, object>
     */
    public function __invoke(): array
    {
        $parameters = $this->repository->findBy(criteria: ['category' => 'pages.privacy'], orderBy: ['position' => 'ASC']);
        $translationRepository = $this->entityManager->getRepository(SiteParameterTranslation::class);

        foreach ($parameters as $parameter) {
            if (!$parameter->isTranslatable()) {
                continue;
            }

            foreach ($translationRepository->findBy(criteria: ['translatable' => $parameter]) as $translation) {
                $parameter->addTranslation(translation: $translation);
            }
        }

        return $parameters;
    }
}
