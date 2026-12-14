<?php

namespace Capco\AppBundle\Normalizer;

use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Twig\MediaExtension;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerAwareTrait;

class ThemeNormalizer implements NormalizerInterface, SerializerAwareInterface, CacheableSupportsMethodInterface
{
    use SerializerAwareTrait;

    public function __construct(
        private UrlGeneratorInterface $router,
        private readonly ObjectNormalizer $normalizer,
        private MediaExtension $mediaExtension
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

        if (
            \in_array(needle: 'ElasticsearchEvent', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchProposalNestedTheme', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchProjectNestedTheme', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchEventNestedTheme', haystack: $groups, strict: true)
        ) {
            return $data;
        }

        $data['media']['url'] = $this->mediaExtension->getMediaUrl(
            media: $object->getMedia(),
            format: 'default_slider'
        );

        return $data;
    }

    public function supportsNormalization($data, $format = null)
    {
        return $data instanceof Theme;
    }
}
