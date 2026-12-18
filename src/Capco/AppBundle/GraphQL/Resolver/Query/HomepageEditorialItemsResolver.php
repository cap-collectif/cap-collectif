<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\SocialNetwork;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Repository\PostRepository;
use Capco\AppBundle\Repository\SocialNetworkRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Capco\AppBundle\Resolver\SectionResolver;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

final class HomepageEditorialItemsResolver implements QueryInterface
{
    public function __construct(
        private readonly ThemeRepository $themes,
        private readonly PostRepository $posts,
        private readonly SocialNetworkRepository $socialNetworks,
        private readonly SectionResolver $sections,
    ) {}

    /**
     * @param 'news'|'social-networks'|'themes' $type
     *
     * @return array<Post|SocialNetwork|Theme>
     */
    public function __invoke(Section $section, string $type): array
    {
        if ($section->getType() !== $type || !$this->sections->isDisplayable($section)) {
            return [];
        }

        $limit = $section->getNbObjects() ?? 4;

        return match ($type) {
            'themes' => iterator_to_array($this->themes->getLast($limit), false),
            'news' => iterator_to_array($this->posts->getLast($limit), false),
            'social-networks' => $this->socialNetworks->getEnabled(),
        };
    }
}
