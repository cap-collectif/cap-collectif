<?php

namespace Capco\AppBundle\Normalizer;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Twig\MediaExtension;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerAwareTrait;

class EventNormalizer implements NormalizerInterface, SerializerAwareInterface, CacheableSupportsMethodInterface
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

    /** @var Event */
    public function normalize($object, $format = null, array $context = [])
    {
        $groups
            = isset($context['groups']) && \is_array(value: $context['groups']) ? $context['groups'] : [];
        $data = $this->normalizer->normalize(object: $object, format: $format, context: $context);
        $trans = [];
        $translations = $object->getTranslations();
        foreach ($translations as $translation) {
            $locale = $translation->getLocale();
            $slug = $translation->getSlug();
            $trans[] = [
                'locale' => $locale,
                'slug' => $slug,
            ];
        }
        $data['translations'] = $trans;
        if (\in_array(needle: 'ElasticsearchEvent', haystack: $groups, strict: true)) {
            $data['isRegistrable'] = $object->isRegistrable();

            return $data;
        }

        $data['_links'] = [
            'show' => $this->router->generate(
                name: 'app_event_show',
                parameters: [
                    'slug' => self::getSlug(event: $object),
                ],
                referenceType: true
            ),
        ];

        $data['media']['url'] = $this->mediaExtension->getMediaUrl(
            media: $object->getMedia(),
            format: 'default_slider'
        );

        return $data;
    }

    public function supportsNormalization($data, $format = null)
    {
        return $data instanceof Event;
    }

    private static function getSlug(Event $event): string
    {
        if ('' !== $event->getSlug(locale: null, fallbackToDefault: true)) {
            return $event->getSlug(locale: null, fallbackToDefault: true);
        }

        foreach ($event->getTranslations() as $translation) {
            if ('' !== $translation->getSlug()) {
                return $translation->getSlug();
            }
        }

        return (string) $event->getId();
    }
}
