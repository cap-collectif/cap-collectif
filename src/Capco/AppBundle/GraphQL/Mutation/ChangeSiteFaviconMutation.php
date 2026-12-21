<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\SiteImage;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\SiteImageRepository;
use Capco\AppBundle\SiteImage\SiteFaviconProcessor;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class ChangeSiteFaviconMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private SiteImageRepository $siteImageRepository,
        private SiteFaviconProcessor $siteFaviconProcessor,
        private EntityManagerInterface $em,
        private MediaRepository $mediaRepository
    ) {}

    /**
     * @return array<string, SiteImage>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $mediaId = $input->offsetGet(offset: 'mediaId');

        $media = $this->mediaRepository->find(id: $mediaId);
        $siteFavicon = $this->siteImageRepository->getSiteFavicon();

        if (!$siteFavicon) {
            throw new \RuntimeException(message: 'No site favicon entry!');
        }

        if (!$media) {
            throw new UserError(message: 'Media not found!');
        }

        $siteFavicon->setMedia(media: $media);

        $this->em->flush();

        $this->siteFaviconProcessor->process(siteFavicon: $siteFavicon);

        return compact(var_name: 'siteFavicon');
    }
}
