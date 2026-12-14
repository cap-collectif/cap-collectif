<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class HighlightedContentExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter(name: 'capco_is_first_highlighted', callable: [
                HighlightedContentRuntime::class,
                'isFirstHighlightedContent',
            ]),
            new TwigFilter(name: 'capco_is_last_highlighted', callable: [
                HighlightedContentRuntime::class,
                'isLastHighlightedContent',
            ]),
        ];
    }
}
