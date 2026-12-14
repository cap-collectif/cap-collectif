<?php

namespace Capco\AppBundle\Normalizer;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\AppBundle\Repository\AbstractVoteRepository;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Search\VoteSearch;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerAwareTrait;

class OpinionNormalizer implements NormalizerInterface, SerializerAwareInterface, CacheableSupportsMethodInterface
{
    use SerializerAwareTrait;

    public function __construct(
        private readonly UrlGeneratorInterface $router,
        private readonly ObjectNormalizer $normalizer,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly AbstractVoteRepository $voteRepository,
        private readonly Manager $toggleManager,
        private readonly VoteSearch $voteSearch,
        private readonly ArgumentRepository $argumentRepository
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
            \in_array(needle: 'ElasticsearchArgumentNestedOpinion', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchVoteNestedOpinion', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchSourceNestedOpinion', haystack: $groups, strict: true)
            || \in_array(needle: 'ElasticsearchFollowerNestedOpinion', haystack: $groups, strict: true)
        ) {
            return $data;
        }

        // We calculate the votes counts directly with ES instead of the symfony command (capco:compute:counters)
        $voteCountOk = 0;
        $voteCountNok = 0;
        $voteCountMitige = 0;
        $votes = $this->voteSearch->getVotesCountsByOpinion(opinionId: $object->getId());
        $data['votesCount'] = $votes->getTotalHits();
        foreach ($votes->getAggregation(name: 'votesCounts')['buckets'] as $voteCounts) {
            $voteValue = $voteCounts['key'];
            if (OpinionVote::VOTE_OK === $voteValue) {
                $voteCountOk = $voteCounts['doc_count'];
            }

            if (OpinionVote::VOTE_MITIGE === $voteValue) {
                $voteCountMitige = $voteCounts['doc_count'];
            }

            if (OpinionVote::VOTE_NOK === $voteValue) {
                $voteCountNok = $voteCounts['doc_count'];
            }
        }

        $data['votesCountNok'] = $voteCountNok;
        $data['votesCountOk'] = $voteCountOk;
        $data['votesCountMitige'] = $voteCountMitige;
        $data['argumentsCount'] = $this->argumentRepository->countByContributionAndType(contribution: $object);

        $opinionType = $object->getOpinionType();
        $step = $object->getStep();
        $project
            = $step && $step->getProjectAbstractStep()
                ? $step->getProjectAbstractStep()->getProject()
                : null;
        $token = $this->tokenStorage->getToken();
        $user = $token ? $token->getUser() : 'anon.';
        if ($project) {
            $showUrl = $object->getSlug()
                ? $this->router->generate(
                    name: 'app_project_show_opinion',
                    parameters: [
                        'projectSlug' => $project->getSlug(),
                        'stepSlug' => $step->getSlug(),
                        'opinionTypeSlug' => $opinionType->getSlug(),
                        'opinionSlug' => $object->getSlug(),
                    ],
                    referenceType: true
                )
                : null;
            $data['_links'] = [
                'show' => $showUrl,
                'type' => $this->router->generate(
                    name: 'app_project_show_opinions',
                    parameters: [
                        'projectSlug' => $project->getSlug(),
                        'stepSlug' => $step->getSlug(),
                        'consultationSlug' => $opinionType->getConsultation()->getSlug(),
                        'opinionTypeSlug' => $opinionType->getSlug(),
                    ],
                    referenceType: true
                ),
            ];
        }
        $data['userVote']
            = 'anon.' === $user
                ? null
                : $this->voteRepository->getByObjectUser(objectType: 'opinion', object: $object, user: $user);
        $data['hasUserReported'] = 'anon.' === $user ? false : $object->userDidReport($user);
        if (\in_array(needle: 'Opinions', haystack: $groups) && $this->toggleManager->isActive(name: 'votes_evolution')) {
            $data['history'] = [
                'votes' => $this->voteRepository->getHistoryFor(objectType: 'opinion', object: $object),
            ];
        }

        return $data;
    }

    public function supportsNormalization($data, $format = null)
    {
        return $data instanceof Opinion;
    }
}
