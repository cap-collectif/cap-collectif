<?php

namespace Capco\AppBundle\Normalizer;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Twig\MediaExtension;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerAwareTrait;

class PostNormalizer implements NormalizerInterface, SerializerAwareInterface, CacheableSupportsMethodInterface
{
    use SerializerAwareTrait;

    public function __construct(
        private readonly UrlGeneratorInterface $router,
        private readonly ObjectNormalizer $normalizer,
        private readonly MediaExtension $mediaExtension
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

        if (\in_array(needle: 'Elasticsearch', haystack: $groups)) {
            return $data;
        }

        $data['_links']['show'] = $this->router->generate(
            name: 'app_blog_show',
            parameters: ['slug' => $object->translate()->getSlug()],
            referenceType: true
        );

        $data['media']['url'] = $this->mediaExtension->getMediaUrl(
            media: $object->getMedia(),
            format: 'default_slider'
        );

        return $data;
    }

    public function supportsNormalization($data, $format = null)
    {
        return $data instanceof Post;
    }
}
