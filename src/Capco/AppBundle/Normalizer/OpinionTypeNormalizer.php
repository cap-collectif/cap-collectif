<?php

namespace Capco\AppBundle\Normalizer;

use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Resolver\OpinionTypesResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerAwareTrait;

class OpinionTypeNormalizer implements NormalizerInterface, SerializerAwareInterface, CacheableSupportsMethodInterface
{
    use SerializerAwareTrait;

    public function __construct(
        private UrlGeneratorInterface $router,
        private readonly ObjectNormalizer $normalizer,
        private OpinionTypesResolver $resolver
    ) {}

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }

    public function normalize($object, $format = null, array $context = [])
    {
        $groups
            = isset($context['groups']) && \is_array(value: $context['groups']) ? $context['groups'] : [];
        $data = $this->normalizer->normalize(object: $object, format: $format, context: $context);

        if (\in_array(needle: 'ElasticsearchOpinionNestedOpinionType', haystack: $groups, strict: true)) {
            return $data;
        }
        if (\in_array(needle: 'OpinionTypeLinks', haystack: $groups)) {
            $availableTypes = $this->resolver->getAvailableLinkTypesForConsultation(
                consultation: $object->getConsultation()
            );

            $serializedTypes = [];
            foreach ($availableTypes as $type) {
                $serializedTypes[] = $this->normalizer->normalize(object: $type, format: $format, context: $context);
            }

            $data['availableLinkTypes'] = $serializedTypes;

            return $data;
        }

        return null;
    }

    public function supportsNormalization($data, $format = null)
    {
        return $data instanceof OpinionType;
    }
}
