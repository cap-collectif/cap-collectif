<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\SocialNetwork;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Entity\Video;
use Capco\AppBundle\Repository\PostRepository;
use Capco\AppBundle\Repository\SocialNetworkRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Capco\AppBundle\Repository\VideoRepository;
use Capco\AppBundle\Resolver\SectionResolver;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

final class HomepageEditorialItemsResolver implements QueryInterface
{
    public function __construct(
        private readonly ThemeRepository $themes,
        private readonly PostRepository $posts,
        private readonly SocialNetworkRepository $socialNetworks,
        private readonly VideoRepository $videos,
        private readonly SectionResolver $sections,
    ) {}

    /**
     * @param 'news'|'social-networks'|'themes'|'videos' $type
     *
     * @return array<Post|SocialNetwork|Theme|Video>
     */
    public function __invoke(Section $section, string $type): array
    {
        if ($section->getType() !== $type || !$this->sections->isDisplayable(section: $section)) {
            return [];
        }

        $limit = $section->getNbObjects() ?? 4;

        return match ($type) {
            'themes' => iterator_to_array(iterator: $this->themes->getLast(limit: $limit), preserve_keys: false),
            'news' => iterator_to_array(iterator: $this->posts->getLast(limit: $limit), preserve_keys: false),
            'social-networks' => $this->socialNetworks->getEnabled(),
            'videos' => $this->videos->getLast(limit: $limit),
        };
    }
}
