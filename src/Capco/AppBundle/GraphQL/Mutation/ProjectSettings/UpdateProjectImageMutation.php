<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProjectSettings;

use Capco\AppBundle\Entity\SiteImage;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\SiteImageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UpdateProjectImageMutation implements MutationInterface
{
    use MutationTrait;

    final public const PROJECT_IMAGE_NOT_FOUND = 'PROJECT_IMAGE_NOT_FOUND';

    public function __construct(
        private readonly SiteImageRepository $repository,
        private readonly MediaRepository $mediaRepository,
        private readonly EntityManagerInterface $entityManager
    ) {}

    /**
     * @return array{siteImage?: SiteImage, errorCode?: string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        try {
            $siteImage = $this->repository->find(id: $input->offsetGet(offset: 'id'));
            if (!$siteImage instanceof SiteImage || 'pages.projects' !== $siteImage->getCategory()) {
                throw new UserError(message: self::PROJECT_IMAGE_NOT_FOUND);
            }
            $mediaId = $input->offsetGet(offset: 'mediaId');
            $siteImage->setMedia(media: $mediaId ? $this->mediaRepository->find(id: $mediaId) : null);
            $siteImage->setIsEnabled(isEnabled: (bool) $input->offsetGet(offset: 'isEnabled'));
            $this->entityManager->flush();
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        $cacheDriver = $this->entityManager->getConfiguration()->getResultCacheImpl();
        $cacheDriver->delete(id: SiteImageRepository::getValuesIfEnabledCacheKey());

        return ['siteImage' => $siteImage];
    }
}
