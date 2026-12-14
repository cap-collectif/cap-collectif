<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class HomepageSectionExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                name: 'get_highlighted_content',
                callable: [HomepageSectionRuntime::class, 'getHighlightedContent'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_last_videos',
                callable: [HomepageSectionRuntime::class, 'getLastVideos'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_last_projects',
                callable: [HomepageSectionRuntime::class, 'getLastProjects'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_custom_projects',
                callable: [HomepageSectionRuntime::class, 'getCustomProjects'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_last_themes',
                callable: [HomepageSectionRuntime::class, 'getLastThemes'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_last_posts',
                callable: [HomepageSectionRuntime::class, 'getLastPosts'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_social_networks',
                callable: [HomepageSectionRuntime::class, 'getSocialNetworks'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_last_proposals',
                callable: [HomepageSectionRuntime::class, 'getLastProposals'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_metrics_section',
                callable: [HomepageSectionRuntime::class, 'getMetricsSection'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'get_projects_map',
                callable: [HomepageSectionRuntime::class, 'getProjectsMap'],
                options: ['is_safe' => ['html']]
            ),
        ];
    }
}
