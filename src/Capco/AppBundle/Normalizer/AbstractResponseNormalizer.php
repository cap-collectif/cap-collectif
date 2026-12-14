<?php

namespace Capco\AppBundle\Normalizer;

use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Doctrine\ORM\PersistentCollection;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerAwareTrait;

class AbstractResponseNormalizer implements NormalizerInterface, SerializerAwareInterface, CacheableSupportsMethodInterface
{
    use SerializerAwareTrait;

    public function __construct(
        private readonly ObjectNormalizer $normalizer
    ) {}

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }

    /**
     * @param mixed      $object
     * @param null|mixed $format
     */
    public function normalize($object, $format = null, array $context = [])
    {
        $data = $this->normalizer->normalize(object: $object, format: $format, context: $context);
        if (!$object instanceof MediaResponse) {
            if (\is_string(value: $responseValue = $object->getValue())) {
                // We do not need HTML tags in ES.
                $data['textValue'] = strip_tags(string: $responseValue);
            } else {
                $data['objectValue'] = $responseValue;
            }
        } else {
            /** @var PersistentCollection $medias */
            $medias = $object->getMedias();
            $mappedValues = [];

            foreach ($medias->toArray() as $key => $media) {
                $mappedValues[$key] = $media->getId();
            }

            $data['medias'] = $mappedValues;
        }

        return $data;
    }

    /**
     * @param mixed      $data
     * @param null|mixed $format
     */
    public function supportsNormalization($data, $format = null): bool
    {
        return $data instanceof AbstractResponse;
    }
}
