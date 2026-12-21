<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\MediaRepository;
use Liip\ImagineBundle\Binary\BinaryInterface;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Liip\ImagineBundle\Imagine\Data\DataManager;
use Liip\ImagineBundle\Imagine\Filter\FilterManager;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CropMediaMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly MediaRepository $mediaRepository,
        private readonly MediaProvider $mediaProvider,
        private readonly CacheManager $cacheManager,
        private readonly FilterManager $filterManager,
        private readonly DataManager $dataManager
    ) {}

    /**
     * @return array<string, Media>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $filters = $args->offsetGet(offset: 'filters');
        $media = $this->mediaRepository->find(id: $args->offsetGet(offset: 'mediaId'));
        if (!$media) {
            throw new \InvalidArgumentException(message: 'This media does not exist.');
        }

        $file = $this->mediaProvider->getOrGenerateReferenceFile(media: $media);
        $filter = 'cropped_media';
        $runtimeFilters = [
            'crop' => [
                'size' => [$filters['size']['width'], $filters['size']['height']],
                'start' => [$filters['start']['x'], $filters['start']['y']],
            ],
        ];

        $filteredBinary = $this->createFilteredBinary(path: $file->getName(), filter: $filter, runtimeFilters: $runtimeFilters);
        $this->cacheManager->store(binary: $filteredBinary, path: $file->getName(), filter: $filter);

        return compact(var_name: 'media');
    }

    private function createFilteredBinary(
        $path,
        $filter,
        array $runtimeFilters = []
    ): BinaryInterface {
        $binary = $this->dataManager->find(filter: $filter, path: $path);

        return $this->filterManager->applyFilter(binary: $binary, filter: $filter, runtimeConfig: [
            'filters' => $runtimeFilters,
        ]);
    }
}
