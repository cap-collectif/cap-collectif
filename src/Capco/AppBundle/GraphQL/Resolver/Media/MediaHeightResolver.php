<?php

namespace Capco\AppBundle\GraphQL\Resolver\Media;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Helper\MediaSizeRetriever;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class MediaHeightResolver implements QueryInterface
{
    public function __construct(
        private readonly MediaSizeRetriever $mediaSizeRetriever
    ) {}

    public function __invoke(Media $media): ?int
    {
        return $this->mediaSizeRetriever->getSize(media: $media)['height'];
    }
}
