<?php

namespace Capco\AppBundle\Normalizer;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\AppBundle\Helper\ProjectHelper;
use Capco\AppBundle\Repository\EventRepository;
use Capco\AppBundle\Resolver\ContributionResolver;
use Capco\AppBundle\Resolver\StepResolver;
use Capco\AppBundle\Twig\MediaExtension;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerAwareTrait;

class ProjectNormalizer implements NormalizerInterface, SerializerAwareInterface, CacheableSupportsMethodInterface
{
    use SerializerAwareTrait;

    public function __construct(
        private readonly UrlGeneratorInterface $router,
        private readonly ObjectNormalizer $normalizer,
        private readonly ProjectHelper $helper,
        private readonly MediaExtension $mediaExtension,
        private readonly StepResolver $stepResolver,
        private readonly ContributionResolver $contributionResolver,
        private readonly EventRepository $eventRepository
    ) {}

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }

    public function normalize($object, $format = null, array $context = [])
    {
        $groups
            = isset($context['groups']) && \is_array(value: $context['groups']) ? $context['groups'] : [];

        /** @var Project $object */
        $data = $this->normalizer->normalize(object: $object, format: $format, context: $context);

        // Full serialization
        if (\in_array(needle: 'ElasticsearchProject', haystack: $groups, strict: true)) {
            $data['contributionsCount'] = $this->contributionResolver->countProjectContributions(
                project: $object
            );
            $data['restrictedGroupIds'] = $this->getProjectGroupIds(project: $object);
            $data['eventCount'] = $this->eventRepository->countByProject(projectId: $object->getId());
            $data['authors'] = [];

            /** @var ProjectAuthor $projectAuthor */
            foreach ($object->getAuthors() as $projectAuthor) {
                $data['authors'][] = $this->normalizer->normalize(
                    object: $projectAuthor->getAuthor(),
                    format: $format,
                    context: $context
                );
            }

            if ($object->getOwner()) {
                $data['owner']['username'] = $object->getOwner()->getUsername();
            }

            if ($object->isLocalized()) {
                $data['locale'] = [
                    'id' => $object->getLocale()->getId(),
                    'code' => $object->getLocaleCode(),
                ];
            }

            return $data;
        }

        // We do not need all fields
        if (
            \in_array(needle: 'ElasticsearchNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchVoteNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchCommentNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchArgumentNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchDebateArgumentNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchSourceNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchReplyNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchOpinionNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchVersionNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchProposalNestedProject', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchEventNestedProject', haystack: $groups, strict: true)
        ) {
            $data['restrictedGroupIds'] = $this->getProjectGroupIds(project: $object);
            $data['authors'] = [];
            foreach ($object->getAuthors() as $projectAuthor) {
                $data['authors'][] = $this->normalizer->normalize(
                    object: $projectAuthor->getAuthor(),
                    format: $format,
                    context: $context
                );
            }

            return $data;
        }

        $links = [
            'show' => $this->stepResolver->getFirstStepLinkForProject(project: $object),
            'external' => $object->getExternalLink(),
        ];

        if (\in_array(needle: 'ProjectAdmin', haystack: $groups, strict: true)) {
            $links['admin'] = $this->router->generate(
                name: 'admin_capco_app_project_edit',
                parameters: ['id' => $object->getId()],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            );
        }

        $abstractSteps = $this->helper->getAbstractSteps(project: $object);
        $steps = [];
        foreach ($abstractSteps as $abstractStep) {
            $newContext = $context;
            $newContext['groups'] = ['Steps'];
            $steps[] = $this->normalizer->normalize(object: $abstractStep, format: 'json', context: $newContext);
        }

        $data['_links'] = $links;
        if ($steps) {
            $data['steps'] = $steps;
        }
        if (\in_array(needle: 'Projects', haystack: $groups, strict: true) && $object->getCover()) {
            $data['cover'] = [
                'url' => $this->mediaExtension->getMediaUrl(media: $object->getCover(), format: 'default_project'),
            ];
        }

        return $data;
    }

    public function supportsNormalization($data, $format = null): bool
    {
        return $data instanceof Project;
    }

    /**
     * @return array<string>
     */
    private function getProjectGroupIds(Project $project): array
    {
        $mappedValues = [];

        foreach ($project->getRestrictedViewerGroups()->toArray() as $key => $group) {
            $mappedValues[$key] = $group->getId();
        }

        return $mappedValues;
    }
}
