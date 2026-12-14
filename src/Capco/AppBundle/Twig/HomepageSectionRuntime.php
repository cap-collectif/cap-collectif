<?php

namespace Capco\AppBundle\Twig;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Repository\HighlightedContentRepository;
use Capco\AppBundle\Repository\PostRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\SocialNetworkRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Capco\AppBundle\Repository\VideoRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;

class HomepageSectionRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly HighlightedContentRepository $highlightedContentRepository,
        private readonly VideoRepository $videoRepository,
        private readonly ProjectRepository $projectRepository,
        private readonly ThemeRepository $themeRepository,
        private readonly PostRepository $postRepository,
        private readonly SocialNetworkRepository $networkRepository,
        private readonly ProposalRepository $proposalRepository,
        private readonly SerializerInterface $serializer,
        private readonly Environment $twig,
        private readonly TokenStorageInterface $tokenStorage
    ) {}

    public function getHighlightedContent(?Section $section = null): string
    {
        $highlighteds = $this->highlightedContentRepository->getAllOrderedByPosition(limit: 4);
        $props = $this->serializer->serialize(data: ['highlighteds' => $highlighteds], format: 'json', context: [
            'groups' => [
                'HighlightedContent',
                'Posts',
                'Events',
                'Projects',
                'Themes',
                'ThemeDetails',
                'Default',
                'Proposals',
            ],
        ]);

        return $this->twig->render(
            name: '@CapcoApp/Homepage/highlighted.html.twig',
            context: compact('props', 'section')
        );
    }

    public function getLastVideos(
        ?int $max = null,
        ?int $offset = null,
        ?Section $section = null
    ): string {
        $max ??= 4;
        $offset ??= 0;
        $videos = $this->videoRepository->getLast(limit: $max, offset: $offset);

        return $this->twig->render(
            name: '@CapcoApp/Homepage/videos.html.twig',
            context: compact('videos', 'section')
        );
    }

    public function getLastProjects(
        ?int $max = null,
        ?int $offset = null,
        ?Section $section = null
    ): string {
        $max ??= 3;
        $user = ($token = $this->tokenStorage->getToken()) ? $token->getUser() : null;
        $count = $this->projectRepository->countPublished(viewer: $user);

        return $this->twig->render(
            name: '@CapcoApp/Homepage/lastProjects.html.twig',
            context: compact('max', 'count', 'section')
        );
    }

    public function getCustomProjects(?Section $section = null): string
    {
        $user = ($token = $this->tokenStorage->getToken()) ? $token->getUser() : null;
        $count = $this->projectRepository->countPublished(viewer: $user);
        $projectsCount = $section->getSectionProjects()->count();

        return $this->twig->render(
            name: '@CapcoApp/Homepage/listCustomProjects.html.twig',
            context: compact('count', 'section', 'projectsCount')
        );
    }

    public function getLastThemes(
        ?int $max = null,
        ?int $offset = null,
        ?Section $section = null
    ): string {
        $max ??= 4;
        $offset ??= 0;
        $topics = $this->themeRepository->getLast(limit: $max, offset: $offset);

        return $this->twig->render(
            name: '@CapcoApp/Homepage/lastThemes.html.twig',
            context: compact('topics', 'section')
        );
    }

    public function getLastPosts(
        ?int $max = null,
        ?int $offset = null,
        ?Section $section = null
    ): string {
        $max ??= 4;
        $offset ??= 0;
        $posts = $this->postRepository->getLast(limit: $max, offset: $offset);

        return $this->twig->render(
            name: '@CapcoApp/Homepage/lastPosts.html.twig',
            context: compact('posts', 'section')
        );
    }

    public function getSocialNetworks(?Section $section = null): string
    {
        $socialNetworks = $this->networkRepository->getEnabled();

        return $this->twig->render(
            name: '@CapcoApp/Homepage/socialNetworks.html.twig',
            context: compact('socialNetworks', 'section')
        );
    }

    public function getLastProposals(
        ?int $max = 4,
        ?int $offset = 0,
        ?Section $section = null
    ): string {
        if ($section && $section->getStep() && $section->getStep()->isCollectStep()) {
            $results = $this->proposalRepository->getLastByStep(limit: $max, offset: $offset, step: $section->getStep());
        } else {
            $results = $this->proposalRepository->getLast(limit: $max, offset: $offset);
        }

        $proposals = [];

        foreach ($results as $key => $proposal) {
            $proposals[$key] = $proposal->getId();
        }

        return $this->twig->render(
            name: '@CapcoApp/Homepage/lastProposals.html.twig',
            context: compact('proposals', 'section')
        );
    }

    public function getMetricsSection(?Section $section): string
    {
        $props = $this->serializer->serialize(data: $section, format: 'json', context: [
            'groups' => ['Section'],
        ]);

        return $this->twig->render(name: '@CapcoApp/Homepage/metrics.html.twig', context: compact(var_name: 'props'));
    }

    public function getProjectsMap(?Section $section): string
    {
        $user = ($token = $this->tokenStorage->getToken()) ? $token->getUser() : null;
        $count = $this->projectRepository->countPublished(viewer: $user);

        return $this->twig->render(name: '@CapcoApp/Homepage/projectsMap.html.twig', context: compact(var_name: 'count'));
    }
}
